<?php

namespace Tests\Feature;

use App\Services\AuthSecurityService;
use App\Services\AuthService;
use App\Services\DatasetService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PerformanceBudgetTest extends TestCase
{
    public function test_admin_stays_under_query_budget_with_zero_external_http_egress(): void
    {
        Http::preventStrayRequests();

        $officerRow = DB::table('officer_profiles')->where('is_active', true)->first();
        $this->assertNotNull($officerRow, 'Active officer profile is required for admin query budget test.');
        $officer = AuthService::profileArray($officerRow);
        $sessionVersion = AuthSecurityService::getSessionVersion($officer['id']);

        $queries = [];
        DB::listen(function ($q) use (&$queries) {
            $queries[] = preg_replace('/\s+/', ' ', trim($q->sql));
        });

        foreach (['/admin', '/admin?tab=datasets', '/admin?tab=logs'] as $uri) {
            DatasetService::flushCache();
            $queries = [];

            $response = $this->withSession([
                AuthService::SESSION_KEY => $officer,
                AuthService::SESSION_VERSION_KEY => $sessionVersion,
                AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
            ])->get($uri);

            $response->assertOk();

            $total = count($queries);
            $unique = count(array_unique($queries));
            $duplicates = $total - $unique;

            $this->assertLessThan(18, $total, "Expected {$uri} cold cache to execute < 18 queries, got {$total}.");
            $this->assertSame(0, $duplicates, "Expected {$uri} to have 0 duplicate queries, got {$duplicates}.");
        }
    }

    public function test_public_routes_render_with_zero_external_http_egress(): void
    {
        Http::preventStrayRequests();

        foreach (['/', '/dataset', '/wilayah', '/analisis', '/analisis/eksplorasi', '/jadwal-rilis', '/api-docs'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}
