<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReleaseCalendarService;
use Illuminate\Http\Request;

class ReleaseCalendarApiController extends Controller
{
    private static function parseQuery(Request $request): array
    {
        $monthRaw = $request->query('month');
        $month = ($monthRaw !== null && $monthRaw !== '' && $monthRaw !== 'all') ? (int) $monthRaw : 'all';

        return [
            'month' => $month,
            'producer' => (string) ($request->query('producer') ?? 'all'),
            'periodicity' => (string) ($request->query('periodicity') ?? 'all'),
            'search' => (string) ($request->query('search') ?? ''),
        ];
    }

    public function index(Request $request)
    {
        $query = self::parseQuery($request);
        if (is_int($query['month']) && ($query['month'] < 1 || $query['month'] > 12)) {
            return response()->json(['status' => 'error', 'message' => 'month tidak valid.'], 400);
        }
        $page = (int) ($request->query('page') ?? 1);
        $pageSize = (int) ($request->query('pageSize') ?? 24);
        $result = ReleaseCalendarService::getReleasePage($query, $page, $pageSize);

        return response()->json(['status' => 'success', 'data' => $result]);
    }

    public function show(string $id)
    {
        $item = ReleaseCalendarService::getReleaseScheduleById($id);
        if (! $item) {
            return response()->json(['status' => 'error', 'message' => 'Item jadwal rilis tidak ditemukan: '.$id], 404);
        }

        return response()->json($item);
    }

    public function export(Request $request)
    {
        $query = self::parseQuery($request);
        $items = ReleaseCalendarService::getReleaseSchedules([
            'search' => $query['search'] ?: null,
            'producer' => $query['producer'] !== 'all' ? $query['producer'] : null,
            'periodicity' => $query['periodicity'] !== 'all' ? $query['periodicity'] : null,
            'month' => $query['month'],
        ]);

        $headers = [
            'ID', 'Nama Data', 'Produsen Data', 'Jadwal Pemutakhiran', 'Status Jadwal', 'Bulan Rilis',
            'Periodisasi', 'Satuan', 'Klasifikasi', 'Bidang Urusan', 'Definisi', 'Konsep',
            'ID DDD', 'ID DDP', 'Kode Standar Data', 'Padanan Katalog',
        ];
        $escape = fn ($value) => '"'.str_replace('"', '""', (string) ($value ?? '')).'"';

        $lines = [implode(',', array_map($escape, $headers))];
        foreach ($items as $item) {
            $row = [
                $item['id'], $item['title'], $item['producer'], $item['scheduleRaw'], $item['scheduleStatus'],
                implode(' ', $item['releaseMonths']),
                $item['periodicity'] ?: '(Tidak Disebutkan)',
                $item['unit'],
                $item['classification'] ?: '(Tidak Disebutkan)',
                $item['sector'], $item['definition'], $item['concept'],
                $item['sourceRefs']['ddd'] ?? '', $item['sourceRefs']['ddp'] ?? '', $item['sourceRefs']['kodeStandar'] ?? '',
                $item['catalogSlug'] ?? 'Belum terbit',
            ];
            $lines[] = implode(',', array_map($escape, $row));
        }
        $csv = "\xEF\xBB\xBF".implode("\r\n", $lines);
        $filename = 'jadwal-rilis-data-kalbar-'.now()->format('Y-m-d').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
