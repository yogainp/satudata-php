<?php

namespace App\Services;

class AuthService
{
    public const SESSION_KEY = 'officer';

    public static function current(): ?array
    {
        $officer = session(self::SESSION_KEY);

        return is_array($officer) ? $officer : null;
    }

    public static function login(string $identifier, string $password): ?array
    {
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
        if (! $found || empty($found->password_hash)) {
            return null;
        }
        if (! \Illuminate\Support\Facades\Hash::check($password, $found->password_hash)) {
            return null;
        }

        $officer = self::profileArray($found);
        session([self::SESSION_KEY => $officer]);
        session()->regenerate();

        \Illuminate\Support\Facades\DB::table('officer_profiles')
            ->where('id', $found->id)
            ->update(['last_login_at' => now()]);

        return $officer;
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

    public static function logout(): void
    {
        session()->forget(self::SESSION_KEY);
        session()->invalidate();
        session()->regenerateToken();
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

            return $own === $datasetOrgSlug || str_contains($datasetOrgSlug, $own) || str_contains($own, $datasetOrgSlug);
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
