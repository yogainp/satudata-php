<?php

namespace Tests\Feature;

use App\Services\AuthSecurityService;
use App\Services\AuthService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityAndAuthTest extends TestCase
{
    public function test_security_headers_are_applied_globally(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $this->assertStringContainsString('report-uri /api/csp-report', (string) $response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_csp_report_endpoint_validates_and_accepts_reports(): void
    {
        $this->post('/api/csp-report', [], ['Content-Type' => 'application/json'])
            ->assertStatus(415);

        $payload = json_encode([
            'csp-report' => [
                'violated-directive' => 'script-src',
                'blocked-uri' => 'https://example.test/evil.js',
                'source-file' => 'https://data.kalbarprov.go.id/',
                'line-number' => 10,
            ],
        ]);

        $this->call('POST', '/api/csp-report', [], [], [], [
            'CONTENT_TYPE' => 'application/csp-report',
        ], $payload)->assertStatus(204);
    }

    public function test_login_rate_limit_locks_after_five_failures_and_clears(): void
    {
        $identifier = 'test-lockout-'.uniqid().'@kalbarprov.go.id';
        $ip = '127.0.0.1';
        $bucketKey = AuthSecurityService::makeRateLimitKey($ip, $identifier);
        $identifierHash = AuthSecurityService::hashAuthValue($identifier);

        try {
            for ($i = 0; $i < AuthSecurityService::MAX_FAILED_ATTEMPTS; $i++) {
                $this->postJson('/api/v1/auth/login', [
                    'identifier' => $identifier,
                    'password' => 'salah-password',
                ])->assertStatus(401);
            }

            $blocked = $this->postJson('/api/v1/auth/login', [
                'identifier' => $identifier,
                'password' => 'salah-password',
            ]);
            $blocked->assertStatus(429);
            $blocked->assertHeader('Retry-After');
            $this->assertGreaterThan(0, (int) $blocked->json('retryAfterSeconds'));

            $auditCount = DB::table('auth_audit_logs')
                ->where('identifier_hash', $identifierHash)
                ->where('event_type', 'LOGIN_BLOCKED')
                ->count();
            $this->assertGreaterThanOrEqual(1, $auditCount);
        } finally {
            DB::table('login_attempts')->where('bucket_key', $bucketKey)->delete();
            DB::table('auth_audit_logs')->where('identifier_hash', $identifierHash)->delete();
        }
    }

    public function test_idle_timeout_and_session_revocation_invalidate_admin_session(): void
    {
        $officerId = 'test-officer-'.uniqid();
        $officer = [
            'id' => $officerId,
            'name' => 'Test Officer',
            'nip' => '199001012020011001',
            'role' => 'walidata_diskominfo',
            'organization_name' => 'Diskominfo',
            'organization_slug' => 'diskominfo',
            'email' => 'test@kalbarprov.go.id',
        ];

        try {
            // Idle > 30 menit -> ditolak 401
            $this->withSession([
                AuthService::SESSION_KEY => $officer,
                AuthService::SESSION_VERSION_KEY => 1,
                AuthService::LAST_ACTIVITY_KEY => now()->subMinutes(40)->timestamp,
            ])->getJson('/api/v1/import-logs')->assertStatus(401);

            // Session version di-revoke -> ditolak 401
            AuthSecurityService::revokeSessions($officerId, 'test_revoke');
            $this->withSession([
                AuthService::SESSION_KEY => $officer,
                AuthService::SESSION_VERSION_KEY => 1,
                AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
            ])->getJson('/api/v1/import-logs')->assertStatus(401);
        } finally {
            DB::table('auth_session_versions')->where('officer_id', $officerId)->delete();
            DB::table('auth_audit_logs')->where('officer_id', $officerId)->delete();
        }
    }

    public function test_rbac_rules_match_role_boundaries(): void
    {
        $superadmin = ['role' => 'superadmin', 'organization_slug' => 'all'];
        $walidata = ['role' => 'walidata_diskominfo', 'organization_slug' => 'diskominfo'];
        $bapperida = ['role' => 'koordinator_bapperida', 'organization_slug' => 'bapperida'];
        $opd = ['role' => 'admin_opd', 'organization_slug' => 'dinas-kesehatan'];
        $opdAll = ['role' => 'admin_opd', 'organization_slug' => 'all'];
        $bps = ['role' => 'pembina_bps', 'organization_slug' => 'bps-kalbar'];

        $this->assertTrue(AuthService::canIngest($superadmin, 'dinas-kesehatan'));
        $this->assertTrue(AuthService::canCurate($superadmin));
        $this->assertTrue(AuthService::canManageTopic($superadmin));

        $this->assertTrue(AuthService::canIngest($walidata, 'dinas-kesehatan'));
        $this->assertTrue(AuthService::canCurate($walidata));
        $this->assertTrue(AuthService::canManageTopic($walidata));

        $this->assertTrue(AuthService::canIngest($bapperida, 'bapperida-kalbar'));
        $this->assertFalse(AuthService::canIngest($bapperida, 'dinas-kesehatan'));
        $this->assertTrue(AuthService::canCurate($bapperida));

        $this->assertTrue(AuthService::canIngest($opd, 'dinas-kesehatan-kalbar'));
        $this->assertFalse(AuthService::canIngest($opd, 'dinas-pendidikan'));
        $this->assertFalse(AuthService::canCurate($opd));

        $this->assertTrue(AuthService::canIngest($opdAll, 'dinas-kesehatan-kalbar'));
        $this->assertTrue(AuthService::canIngest($opdAll, 'dinas-pendidikan'));
        $this->assertFalse(AuthService::canCurate($opdAll));

        $this->assertFalse(AuthService::canIngest($bps, 'bps-kalbar'));
        $this->assertFalse(AuthService::canCurate($bps));
    }

    public function test_pdf_proxy_blocks_disallowed_domains(): void
    {
        $this->getJson('/api/v1/pdf-proxy')->assertStatus(400);
        $this->getJson('/api/v1/pdf-proxy?url=https://evil.com/file.pdf')->assertStatus(403);
        $this->getJson('/api/v1/pdf-proxy?url=http://169.254.169.254/latest/meta-data/')->assertStatus(403);
    }
}
