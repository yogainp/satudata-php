<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Port dari src/services/narrative.service.ts (Phase 37 & 43):
 * Gerbang editorial narasi versi (draft -> pending_review -> approved | rejected)
 * dengan segregation of duties (penulis tidak bisa approve sendiri) dan audit log.
 */
class NarrativeVersionService
{
    public static function listVersions(string $datasetId): array
    {
        return DB::table('narasi_versi')
            ->where('dataset_id', $datasetId)
            ->orderByDesc('versi')
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();
    }

    public static function createDraft(
        string $datasetId,
        string $headline,
        string $narrativeBody,
        array $actor,
        ?string $regionCode = null,
        string $source = 'manual_editor',
        ?array $aiProvenance = null
    ): array {
        if (trim($headline) === '' || trim($narrativeBody) === '') {
            throw new \InvalidArgumentException('Headline dan isi narasi wajib diisi');
        }

        $allowedSources = ['manual_editor', 'nlg_l1', 'nlg_llm'];
        $cleanSource = in_array($source, $allowedSources, true) ? $source : 'manual_editor';

        $lastVersi = (int) (DB::table('narasi_versi')->where('dataset_id', $datasetId)->max('versi') ?? 0);
        $nextVersi = $lastVersi + 1;
        $now = now()->toIso8601String();
        $id = (string) Str::uuid();

        $record = [
            'id' => $id,
            'dataset_id' => $datasetId,
            'region_code' => $regionCode ?: null,
            'versi' => $nextVersi,
            'headline' => trim($headline),
            'narrative_body' => $narrativeBody,
            'status' => 'draft',
            'author_id' => (string) ($actor['id'] ?? ''),
            'author_name' => (string) ($actor['name'] ?? 'Editor'),
            'author_role' => $actor['role'] ?? null,
            'source' => $cleanSource,
            'ai_provider' => $aiProvenance['aiProvider'] ?? null,
            'ai_model' => $aiProvenance['aiModel'] ?? null,
            'prompt_version' => $aiProvenance['promptVersion'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        DB::table('narasi_versi')->insert($record);

        return (array) DB::table('narasi_versi')->where('id', $id)->first();
    }

    public static function submitVersion(string $versiId, array $actor): void
    {
        $row = DB::table('narasi_versi')->where('id', $versiId)->first();
        if (! $row) {
            throw new \RuntimeException('Versi narasi tidak ditemukan');
        }
        if ($row->status !== 'draft') {
            throw new \RuntimeException("Versi berstatus \"{$row->status}\" — hanya draft yang bisa diajukan");
        }

        DB::table('narasi_versi')
            ->where('id', $versiId)
            ->update(['status' => 'pending_review', 'updated_at' => now()->toIso8601String()]);

        self::logVerifikasi((string) $row->dataset_id, 'draft', 'verifikasi_walidata', $actor, null);
    }

    public static function approveVersion(string $versiId, array $actor, ?string $catatan = null): void
    {
        $row = DB::table('narasi_versi')->where('id', $versiId)->first();
        if (! $row) {
            throw new \RuntimeException('Versi narasi tidak ditemukan');
        }
        if ($row->status !== 'pending_review') {
            throw new \RuntimeException("Versi berstatus \"{$row->status}\" — hanya pending_review yang bisa disetujui (gerbang: draft → pending_review → approved)");
        }

        // Phase 43: segregation of duties — penulis tidak boleh menyetujui sendiri.
        $isSelf = (! empty($row->author_id) && (string) $row->author_id === (string) ($actor['id'] ?? ''))
            || (empty($row->author_id) && (string) $row->author_name === (string) ($actor['name'] ?? ''));
        if ($isSelf) {
            throw new \RuntimeException('SELF_APPROVAL: Penulis tidak dapat menyetujui versi narasinya sendiri.');
        }

        $now = now()->toIso8601String();
        DB::transaction(function () use ($versiId, $row, $actor, $catatan, $now) {
            DB::table('narasi_versi')->where('id', $versiId)->update([
                'status' => 'approved',
                'reviewed_by_name' => (string) ($actor['name'] ?? 'Reviewer'),
                'reviewed_at' => $now,
                'catatan_review' => $catatan,
                'updated_at' => $now,
            ]);

            DB::table('datasets')->where('id', $row->dataset_id)->update([
                'narasi_aktif_id' => $versiId,
                'updated_at' => $now,
            ]);
        });

        self::logVerifikasi((string) $row->dataset_id, 'verifikasi_walidata', 'published', $actor, $catatan);
        DatasetService::flushCache();
    }

    public static function rejectVersion(string $versiId, array $actor, string $catatan): void
    {
        if (trim($catatan) === '') {
            throw new \InvalidArgumentException('Catatan penolakan wajib diisi');
        }

        $row = DB::table('narasi_versi')->where('id', $versiId)->first();
        if (! $row) {
            throw new \RuntimeException('Versi narasi tidak ditemukan');
        }
        if ($row->status !== 'pending_review') {
            throw new \RuntimeException("Versi berstatus \"{$row->status}\" — hanya pending_review yang bisa ditolak");
        }

        $now = now()->toIso8601String();
        DB::table('narasi_versi')->where('id', $versiId)->update([
            'status' => 'rejected',
            'reviewed_by_name' => (string) ($actor['name'] ?? 'Reviewer'),
            'reviewed_at' => $now,
            'catatan_review' => trim($catatan),
            'updated_at' => $now,
        ]);

        self::logVerifikasi((string) $row->dataset_id, 'verifikasi_walidata', 'revisi', $actor, trim($catatan));
    }

    private static function logVerifikasi(
        string $datasetId,
        string $dariStatus,
        string $keStatus,
        array $actor,
        ?string $catatan
    ): void {
        try {
            DB::table('data_verifikasi_log')->insert([
                'dataset_id' => $datasetId,
                'dari_status' => $dariStatus,
                'ke_status' => $keStatus,
                'actor_id' => (string) ($actor['id'] ?? ''),
                'actor_name' => (string) ($actor['name'] ?? 'Operator'),
                'actor_nip' => $actor['nip'] ?? null,
                'actor_role' => (string) ($actor['role'] ?? ''),
                'catatan_pemeriksa' => $catatan,
            ]);
        } catch (\Throwable $e) {
            Log::error('[narrative.service] Gagal mencatat data_verifikasi_log', ['error' => $e->getMessage()]);
        }
    }
}
