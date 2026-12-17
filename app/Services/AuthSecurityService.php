<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Port dari src/lib/auth-security.server.ts (Phase 42):
 *  - rate limit login persisten di tabel `login_attempts` (lockout eksponensial);
 *  - audit event login append-only di tabel `auth_audit_logs`;
 *  - versi sesi di tabel `auth_session_versions` untuk revocation;
 *  - idle timeout 30 menit.
 */
class AuthSecurityService
{
    public const MAX_FAILED_ATTEMPTS = 5;

    public const WINDOW_SECONDS = 15 * 60;

    public const BASE_LOCK_SECONDS = 5 * 60;

    public const MAX_LOCK_SECONDS = 60 * 60;

    public const IDLE_TIMEOUT_SECONDS = 30 * 60;

    /** Hash nilai sensitif (IP/identifier) agar tidak tersimpan plaintext. */
    public static function hashAuthValue(string $value): string
    {
        return hash('sha256', mb_strtolower(trim($value)));
    }

    /** Kunci bucket = hash(IP + identifier). */
    public static function makeRateLimitKey(string $ip, string $identifier): string
    {
        return self::hashAuthValue($ip.'|'.$identifier);
    }

    public static function lockDurationSeconds(int $failedCount): int
    {
        $step = max(0, $failedCount - self::MAX_FAILED_ATTEMPTS);

        return (int) min(self::BASE_LOCK_SECONDS * (2 ** $step), self::MAX_LOCK_SECONDS);
    }

    /** @return array{allowed: bool, retryAfterSeconds: int, failedCount: int} */
    public static function checkRateLimit(string $bucketKey): array
    {
        try {
            $row = DB::table('login_attempts')->where('bucket_key', $bucketKey)->first();
        } catch (\Throwable $e) {
            Log::error('[auth-security] Gagal membaca login_attempts', ['error' => $e->getMessage()]);

            return ['allowed' => true, 'retryAfterSeconds' => 0, 'failedCount' => 0];
        }

        if (! $row) {
            return ['allowed' => true, 'retryAfterSeconds' => 0, 'failedCount' => 0];
        }

        $now = now();
        $lockedUntil = $row->locked_until ? Carbon::parse($row->locked_until) : null;
        if ($lockedUntil && $lockedUntil->greaterThan($now)) {
            $retryAfter = max(1, (int) ceil($now->diffInSeconds($lockedUntil, false)));

            return [
                'allowed' => false,
                'retryAfterSeconds' => $retryAfter,
                'failedCount' => (int) $row->failed_count,
            ];
        }

        $lastFailed = Carbon::parse($row->last_failed_at);
        if ((int) $row->failed_count >= self::MAX_FAILED_ATTEMPTS || $lastFailed->diffInSeconds($now) > self::WINDOW_SECONDS) {
            self::clearRateLimit($bucketKey);

            return ['allowed' => true, 'retryAfterSeconds' => 0, 'failedCount' => 0];
        }

        return [
            'allowed' => true,
            'retryAfterSeconds' => 0,
            'failedCount' => (int) $row->failed_count,
        ];
    }

    /** @return array{allowed: bool, retryAfterSeconds: int, failedCount: int} */
    public static function recordFailedAttempt(string $bucketKey): array
    {
        $now = now();
        try {
            $prev = DB::table('login_attempts')->where('bucket_key', $bucketKey)->first();
            $withinWindow = $prev && Carbon::parse($prev->last_failed_at)->diffInSeconds($now) <= self::WINDOW_SECONDS;
            $failedCount = $withinWindow ? ((int) $prev->failed_count + 1) : 1;
            $lockedUntil = $failedCount >= self::MAX_FAILED_ATTEMPTS
                ? $now->copy()->addSeconds(self::lockDurationSeconds($failedCount))
                : null;

            DB::table('login_attempts')->upsert([
                [
                    'bucket_key' => $bucketKey,
                    'failed_count' => $failedCount,
                    'first_failed_at' => $withinWindow ? $prev->first_failed_at : $now->toIso8601String(),
                    'last_failed_at' => $now->toIso8601String(),
                    'locked_until' => $lockedUntil?->toIso8601String(),
                ],
            ], ['bucket_key'], ['failed_count', 'first_failed_at', 'last_failed_at', 'locked_until']);

            if ($lockedUntil && $lockedUntil->greaterThan($now)) {
                return [
                    'allowed' => false,
                    'retryAfterSeconds' => max(1, (int) ceil($now->diffInSeconds($lockedUntil, false))),
                    'failedCount' => $failedCount,
                ];
            }

            return ['allowed' => true, 'retryAfterSeconds' => 0, 'failedCount' => $failedCount];
        } catch (\Throwable $e) {
            Log::error('[auth-security] Gagal menulis login_attempts', ['error' => $e->getMessage()]);

            return ['allowed' => true, 'retryAfterSeconds' => 0, 'failedCount' => 1];
        }
    }

    public static function clearRateLimit(string $bucketKey): void
    {
        try {
            DB::table('login_attempts')->where('bucket_key', $bucketKey)->delete();
        } catch (\Throwable $e) {
            Log::error('[auth-security] Gagal menghapus login_attempts', ['error' => $e->getMessage()]);
        }
    }

    public static function logAuthEvent(
        string $eventType,
        ?string $officerId = null,
        ?string $identifierHash = null,
        ?string $ipHash = null,
        bool $success = false,
        array $metadata = []
    ): void {
        try {
            DB::table('auth_audit_logs')->insert([
                'event_type' => $eventType,
                'officer_id' => $officerId,
                'identifier_hash' => $identifierHash,
                'ip_hash' => $ipHash,
                'success' => $success,
                'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (\Throwable $e) {
            Log::error('[auth-audit] GAGAL MENYIMPAN EVENT AUDIT', [
                'event_type' => $eventType,
                'officer_id' => $officerId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function getSessionVersion(string $officerId): int
    {
        try {
            $row = DB::table('auth_session_versions')->where('officer_id', $officerId)->first();

            return $row ? (int) $row->version : 1;
        } catch (\Throwable $e) {
            Log::error('[auth-security] Gagal membaca auth_session_versions', ['error' => $e->getMessage()]);

            return 1;
        }
    }

    public static function revokeSessions(string $officerId, string $reason): void
    {
        $next = self::getSessionVersion($officerId) + 1;
        try {
            DB::table('auth_session_versions')->upsert([
                [
                    'officer_id' => $officerId,
                    'version' => $next,
                    'updated_at' => now()->toIso8601String(),
                ],
            ], ['officer_id'], ['version', 'updated_at']);
        } catch (\Throwable $e) {
            Log::error('[auth-security] Gagal menyimpan auth_session_versions', ['error' => $e->getMessage()]);
        }

        self::logAuthEvent('SESSION_REVOKED', $officerId, null, null, true, ['reason' => $reason]);
    }

    public static function isSessionRevoked(string $officerId, int $sessionVersion): bool
    {
        return $sessionVersion < self::getSessionVersion($officerId);
    }
}
