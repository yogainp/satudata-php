<?php

namespace Tests\Feature;

use App\Services\AuthService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeoAndApiTest extends TestCase
{
    public function test_sitemap_xml_contains_static_stories_and_datasets(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $content = (string) $response->getContent();
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $content);
        $this->assertStringContainsString('/analisis/panel-perkebunan', $content);
        $this->assertStringContainsString('/dataset/angka-konsumsi-ikan-kalbar', $content);
    }

    public function test_branded_404_page_renders_for_unknown_route(): void
    {
        $this->get('/halaman-tidak-ada-xyz')
            ->assertStatus(404)
            ->assertSee('Data yang Anda cari tidak tersedia')
            ->assertSee('Cari di Katalog');
    }

    public function test_dataset_export_formats_csv_xlsx_and_geojson(): void
    {
        $csv = $this->get('/api/v1/datasets/angka-konsumsi-ikan-kalbar/export?format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('kode_bps,nama_wilayah,tahun', (string) $csv->getContent());

        $xlsx = $this->get('/api/v1/datasets/angka-konsumsi-ikan-kalbar/export?format=xlsx');
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $xlsx->headers->get('Content-Type'));

        $geojson = $this->get('/api/v1/datasets/angka-konsumsi-ikan-kalbar/export?format=geojson');
        $geojson->assertOk();
        $this->assertStringContainsString('application/geo+json', (string) $geojson->headers->get('Content-Type'));
        $decoded = json_decode((string) $geojson->getContent(), true);
        $this->assertSame('FeatureCollection', $decoded['type'] ?? null);
    }

    public function test_release_calendar_api_and_export(): void
    {
        $list = $this->getJson('/api/v1/release-calendar?page=1&pageSize=5');
        $list->assertOk()->assertJsonPath('status', 'success');
        $this->assertGreaterThan(0, $list->json('data.total'));

        $firstId = $list->json('data.items.0.id');
        $this->getJson('/api/v1/release-calendar/'.urlencode((string) $firstId))
            ->assertOk()
            ->assertJsonPath('id', $firstId);

        $export = $this->get('/api/v1/release-calendar/export');
        $export->assertOk();
        $this->assertStringContainsString('text/csv', (string) $export->headers->get('Content-Type'));
    }

    public function test_narrative_generate_supports_all_three_tones(): void
    {
        foreach (['executive', 'public', 'journalist'] as $tone) {
            $res = $this->postJson('/api/v1/narrative/generate', [
                'slug' => 'angka-konsumsi-ikan-kalbar',
                'tone' => $tone,
            ]);
            $res->assertOk()
                ->assertJsonPath('status', 'success')
                ->assertJsonPath('data.tone', $tone);
            $this->assertNotEmpty($res->json('data.headline'));
        }
    }

    public function test_narrative_versions_require_auth_and_block_self_approval(): void
    {
        $this->getJson('/api/v1/narrative/versions?datasetId=any')->assertStatus(401);

        $dataset = DB::table('datasets')->where('slug', 'angka-konsumsi-ikan-kalbar')->first();
        $this->assertNotNull($dataset);

        $author = [
            'id' => 'test-author-'.uniqid(),
            'name' => 'Author Test',
            'nip' => '199001012020011002',
            'role' => 'admin_opd',
            'organization_name' => 'OPD Test',
            'organization_slug' => 'opd-test',
            'email' => 'author@kalbarprov.go.id',
        ];

        $createdId = null;
        try {
            $createRes = $this->withSession([
                AuthService::SESSION_KEY => $author,
                AuthService::SESSION_VERSION_KEY => 1,
                AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
            ])->postJson('/api/v1/narrative/versions', [
                'datasetId' => (string) $dataset->id,
                'headline' => 'Draft Uji Coba',
                'narrativeBody' => 'Isi narasi uji coba untuk tes gerbang editorial.',
            ]);
            $createRes->assertStatus(201)->assertJsonPath('status', 'success');
            $createdId = (string) $createRes->json('data.id');

            // Submit draft -> pending_review
            $this->withSession([
                AuthService::SESSION_KEY => $author,
                AuthService::SESSION_VERSION_KEY => 1,
                AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
            ])->postJson("/api/v1/narrative/versions/{$createdId}", [
                'action' => 'submit',
            ])->assertOk()->assertJsonPath('status', 'success');

            // Self-approval harus ditolak (Phase 43 segregation of duties)
            $selfApprove = $this->withSession([
                AuthService::SESSION_KEY => $author,
                AuthService::SESSION_VERSION_KEY => 1,
                AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
            ])->postJson("/api/v1/narrative/versions/{$createdId}", [
                'action' => 'approve',
            ]);
            $selfApprove->assertStatus(400);
            $this->assertStringContainsString('SELF_APPROVAL', (string) $selfApprove->json('details'));
        } finally {
            if ($createdId) {
                DB::table('narasi_versi')->where('id', $createdId)->delete();
            }
            DB::table('data_verifikasi_log')->where('actor_id', $author['id'])->delete();
        }
    }
}
