<?php

namespace App\Services;

class AuthService
{
    public const SESSION_KEY = 'officer';

    public const SESSION_VERSION_KEY = 'officer_session_version';

    public const LAST_ACTIVITY_KEY = 'officer_last_activity';

    public static function current(): ?array
    {
        $req = app()->bound('request') ? request() : null;
        if ($req && $req->attributes->has('_auth_officer_resolved')) {
            return $req->attributes->get('_auth_officer');
        }

        $officer = session(self::SESSION_KEY);
        if (! is_array($officer) || empty($officer['id'])) {
            if ($req) {
                $req->attributes->set('_auth_officer_resolved', true);
                $req->attributes->set('_auth_officer', null);
            }

            return null;
        }

        $now = now()->timestamp;
        $lastActivity = session(self::LAST_ACTIVITY_KEY);
        if (is_numeric($lastActivity) && ($now - (int) $lastActivity) > AuthSecurityService::IDLE_TIMEOUT_SECONDS) {
            self::clearLocalSession();

            return null;
        }

        $sessionVersion = (int) session(self::SESSION_VERSION_KEY, 1);
        if (AuthSecurityService::isSessionRevoked((string) $officer['id'], $sessionVersion)) {
            self::clearLocalSession();

            return null;
        }

        session([self::LAST_ACTIVITY_KEY => $now]);

        if ($req) {
            $req->attributes->set('_auth_officer_resolved', true);
            $req->attributes->set('_auth_officer', $officer);
        }

        return $officer;
    }

    /**
     * Login dengan rate limit, lockout eksponensial, audit log, & session version.
     *
     * @return array{status: 'ok'|'locked'|'invalid', officer: ?array, retryAfterSeconds: int}
     */
    public static function loginWithSecurity(string $identifier, string $password, string $ip = 'unknown'): array
    {
        $ipHash = AuthSecurityService::hashAuthValue($ip);
        $identifierHash = AuthSecurityService::hashAuthValue($identifier);
        $bucketKey = AuthSecurityService::makeRateLimitKey($ip, $identifier);

        $limit = AuthSecurityService::checkRateLimit($bucketKey);
        if (! $limit['allowed']) {
            AuthSecurityService::logAuthEvent('LOGIN_BLOCKED', null, $identifierHash, $ipHash, false, [
                'retryAfterSeconds' => $limit['retryAfterSeconds'],
            ]);

            return [
                'status' => 'locked',
                'officer' => null,
                'retryAfterSeconds' => $limit['retryAfterSeconds'],
            ];
        }

        $cleanId = mb_strtolower(trim($identifier));
        $cleanNip = preg_replace('/[\s.\-]/', '', $identifier);

        $candidates = \Illuminate\Support\Facades\DB::table('officer_profiles')
            ->where('is_active', true)
            ->get();

        $found = null;
        foreach ($candidates as $row) {
            $email = mb_strtolower((string) $row->email);
            $nip = (string) $row->nip;
            $nipNormalized = preg_replace('/[\s.\-]/', '', $nip);
            if ($email === $cleanId || $nipNormalized === $cleanNip || mb_strtolower($nip) === $cleanId) {
                $found = $row;
                break;
            }
        }
        if (! $found || empty($found->password_hash) || ! \Illuminate\Support\Facades\Hash::check($password, $found->password_hash)) {
            $next = AuthSecurityService::recordFailedAttempt($bucketKey);
            AuthSecurityService::logAuthEvent('LOGIN_FAILED', null, $identifierHash, $ipHash, false, [
                'failedCount' => $next['failedCount'],
            ]);

            return [
                'status' => 'invalid',
                'officer' => null,
                'retryAfterSeconds' => 0,
            ];
        }

        AuthSecurityService::clearRateLimit($bucketKey);

        $officer = self::profileArray($found);
        $sessionVersion = AuthSecurityService::getSessionVersion($officer['id']);
        session([
            self::SESSION_KEY => $officer,
            self::SESSION_VERSION_KEY => $sessionVersion,
            self::LAST_ACTIVITY_KEY => now()->timestamp,
        ]);
        session()->regenerate();

        \Illuminate\Support\Facades\DB::table('officer_profiles')
            ->where('id', $found->id)
            ->update(['last_login_at' => now()]);

        AuthSecurityService::logAuthEvent('LOGIN_SUCCESS', $officer['id'], $identifierHash, $ipHash, true);

        return [
            'status' => 'ok',
            'officer' => $officer,
            'retryAfterSeconds' => 0,
        ];
    }

    public static function login(string $identifier, string $password, string $ip = 'unknown'): ?array
    {
        $result = self::loginWithSecurity($identifier, $password, $ip);

        return $result['status'] === 'ok' ? $result['officer'] : null;
    }

    public static function profileArray(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'name' => (string) $row->name,
            'nip' => (string) $row->nip,
            'role' => (string) $row->role,
            'role_title' => $row->role_title ?? null,
            'is_dual_role' => (bool) ($row->is_dual_role ?? false),
            'dual_role_description' => $row->dual_role_description ?? null,
            'organization_name' => (string) $row->organization_name,
            'organization_slug' => (string) $row->organization_slug,
            'email' => (string) $row->email,
            'avatar_url' => $row->avatar_url ?? null,
        ];
    }

    private static function clearLocalSession(): void
    {
        session()->forget([self::SESSION_KEY, self::SESSION_VERSION_KEY, self::LAST_ACTIVITY_KEY]);
        session()->invalidate();
        session()->regenerateToken();
        if (app()->bound('request')) {
            request()->attributes->remove('_auth_officer_resolved');
            request()->attributes->remove('_auth_officer');
        }
    }

    public static function logout(?string $ip = null): void
    {
        $officer = session(self::SESSION_KEY);
        if (is_array($officer) && ! empty($officer['id'])) {
            $ipHash = $ip ? AuthSecurityService::hashAuthValue($ip) : null;
            AuthSecurityService::logAuthEvent('LOGOUT', (string) $officer['id'], null, $ipHash, true);
            AuthSecurityService::revokeSessions((string) $officer['id'], 'logout');
        }
        self::clearLocalSession();
    }

    public static function canIngest(array $officer, string $datasetOrgSlug): bool
    {
        $datasetOrgSlug = mb_strtolower($datasetOrgSlug);
        if ($datasetOrgSlug === '') {
            return false;
        }
        if (in_array($officer['role'], ['walidata_diskominfo', 'superadmin'], true)) {
            return true;
        }
        if ($officer['role'] === 'koordinator_bapperida') {
            return str_contains($datasetOrgSlug, 'bapperida')
                || str_contains($datasetOrgSlug, 'bappeda')
                || str_contains($datasetOrgSlug, 'perencanaan');
        }
        if ($officer['role'] === 'admin_opd') {
            $own = mb_strtolower((string) ($officer['organization_slug'] ?? ''));
            if ($own === 'all' || $own === '*') {
                return true;
            }

            return $own !== '' && ($own === $datasetOrgSlug || str_contains($datasetOrgSlug, $own) || str_contains($own, $datasetOrgSlug));
        }

        return false;
    }

    public static function canCurate(array $officer): bool
    {
        return in_array($officer['role'], ['walidata_diskominfo', 'koordinator_bapperida', 'superadmin'], true);
    }

    public static function canManageTopic(array $officer): bool
    {
        return self::canCurate($officer);
    }
}
