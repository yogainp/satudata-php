<?php

namespace Tests\Feature;

use App\Services\DatasetService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase1And2FeaturesTest extends TestCase
{
    public function test_public_pages_do_not_leak_internal_developer_jargon(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertDontSee('data_records');

        $analytics = $this->get('/analisis');
        $analytics->assertOk();
        $analytics->assertDontSee('data_records');
        $analytics->assertDontSee('(ISR)');
        $analytics->assertDontSee('needs_review');
        $analytics->assertSee('/analisis/eksplorasi');
    }

    public function test_dataset_json_export_and_phase1_modals_work(): void
    {
        $datasets = DatasetService::getDatasetsForCatalog();
        $this->assertNotEmpty($datasets);
        $slug = $datasets[0]['slug'];

        $page = $this->get('/dataset/'.$slug);
        $page->assertOk();
        $page->assertSee('Sitasi Otomatis Dataset');
        $page->assertSee('Akses API Dataset');
        $page->assertSee('Laporkan Koreksi / Masukan Data');
        $page->assertSee('Hingga 5 Wilayah');

        $jsonExport = $this->get('/api/v1/datasets/'.$slug.'/export?format=json');
        $jsonExport->assertOk();
        $jsonExport->assertHeader('Content-Type', 'application/json; charset=utf-8');
        $jsonExport->assertJsonStructure([
            'dataset' => ['slug', 'title', 'unit', 'organization'],
            'exported_at',
            'total_records',
            'records',
        ]);
    }

    public function test_regional_profile_index_show_and_csv_export(): void
    {
        $index = $this->get('/wilayah');
        $index->assertOk();
        $index->assertSee('Profil Wilayah Kalimantan Barat');

        $show = $this->get('/wilayah/6171');
        $show->assertOk();
        $show->assertSee('6171');

        $export = $this->get('/wilayah/6171/export');
        $export->assertOk();
        $export->assertHeader('Content-Type', 'text/csv; charset=utf-8');
        $this->assertStringContainsString('kode_bps,nama_wilayah,indikator', $export->getContent());

        $this->get('/wilayah/9999')->assertNotFound();
    }

    public function test_cross_indicator_explorer_and_api_docs_pages(): void
    {
        $explore = $this->get('/analisis/eksplorasi');
        $explore->assertOk();
        $explore->assertSee('Eksplorasi Korelasi Lintas-Indikator');
        $explore->assertSee('window.__EXPLORER__');

        $docs = $this->get('/api-docs');
        $docs->assertOk();
        $docs->assertSee('Dokumentasi API Satu Data Kalbar');
        $docs->assertSee('/api/3/action/package_search');
    }

    public function test_data_request_and_correction_submission_persists_and_validates(): void
    {
        $invalid = $this->postJson('/api/v1/data-requests', [
            'type' => 'invalid_type',
        ]);
        $invalid->assertStatus(422);

        $res = $this->postJson('/api/v1/data-requests', [
            'type' => 'correction',
            'dataset_slug' => 'indeks-pembangunan-manusia-kalbar',
            'subject' => 'Uji Koreksi Data IPM',
            'requester_name' => 'Peneliti Uji',
            'requester_email' => 'peneliti@example.test',
            'organization' => 'Bappeda Kalbar',
            'description' => 'Ini adalah pengujian otomatis untuk memastikan tiket koreksi tersimpan.',
        ]);

        $res->assertCreated();
        $res->assertJsonPath('status', 'success');
        $ticket = $res->json('data.ticket_code');
        $this->assertStringStartsWith('KOR-', (string) $ticket);

        $row = DB::table('data_requests')->where('ticket_code', $ticket)->first();
        $this->assertNotNull($row);
        $this->assertSame('open', $row->status);

        // Bersihkan data uji
        DB::table('data_requests')->where('ticket_code', $ticket)->delete();
    }
}
