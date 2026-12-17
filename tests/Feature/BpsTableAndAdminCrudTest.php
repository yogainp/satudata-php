<?php

namespace Tests\Feature;

use App\Services\AuthService;
use App\Services\DatasetService;
use App\Services\ExportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BpsTableAndAdminCrudTest extends TestCase
{
    private function walidataSession(): array
    {
        return [
            AuthService::SESSION_KEY => [
                'id' => 'test-walidata-crud',
                'name' => 'Walidata Test',
                'nip' => '197808122005011003',
                'role' => 'walidata_diskominfo',
                'organization_name' => 'Diskominfo Kalbar',
                'organization_slug' => 'diskominfo-kalbar',
                'email' => 'walidata@kalbarprov.go.id',
            ],
            AuthService::SESSION_VERSION_KEY => 1,
            AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
        ];
    }

    private function opdSession(): array
    {
        return [
            AuthService::SESSION_KEY => [
                'id' => 'test-opd-crud',
                'name' => 'Operator OPD Test',
                'nip' => '199001012020011009',
                'role' => 'admin_opd',
                'organization_name' => 'Dinas Kesehatan',
                'organization_slug' => 'dinkes-kalbar',
                'email' => 'opd@kalbarprov.go.id',
            ],
            AuthService::SESSION_VERSION_KEY => 1,
            AuthService::LAST_ACTIVITY_KEY => now()->timestamp,
        ];
    }

    public function test_public_dataset_page_renders_bps_matrix_table_and_xlsx_matrix_export(): void
    {
        $this->get('/dataset/angka-konsumsi-ikan-kalbar')
            ->assertOk()
            ->assertSee('Tabel Matriks (BPS)')
            ->assertSee('Excel Matriks');

        $res = $this->get('/api/v1/datasets/angka-konsumsi-ikan-kalbar/export?format=xlsx-matrix');
        $res->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $res->headers->get('Content-Type'));
    }

    public function test_walidata_can_create_and_update_dataset_with_presentation_config_and_opd_is_forbidden(): void
    {
        $org = DB::table('organizations')->first();
        $topic = DB::table('topics')->first();
        $this->assertNotNull($org);
        $this->assertNotNull($topic);

        $slug = 'test-tabel-bps-'.uniqid();
        $createdId = null;

        try {
            // Admin OPD tidak boleh membuat tabel baru (403)
            $this->withSession($this->opdSession())
                ->postJson('/api/v1/admin/datasets', [
                    'title' => 'Tabel Uji OPD',
                    'slug' => $slug,
                    'unit' => 'Persen',
                    'organization_id' => (string) $org->id,
                    'topic_id' => (string) $topic->id,
                ])
                ->assertStatus(403);

            // Walidata boleh membuat tabel baru + desain tampilan BPS
            $create = $this->withSession($this->walidataSession())
                ->postJson('/api/v1/admin/datasets', [
                    'title' => 'Tabel Statistik Uji BPS',
                    'slug' => $slug,
                    'description' => 'Deskripsi uji coba tabel BPS',
                    'unit' => 'Persen',
                    'organization_id' => (string) $org->id,
                    'topic_id' => (string) $topic->id,
                    'frequency' => 'tahunan',
                    'polarity' => 'positive',
                    'presentation_config' => [
                        'layout' => 'region_by_year',
                        'default_tab' => 'table',
                        'province_position' => 'top',
                        'row_sort' => 'latest_desc',
                        'decimals' => 1,
                        'footnote' => 'Sumber: Uji Coba BPS',
                        'show_map' => false,
                    ],
                ]);
            $create->assertStatus(201)->assertJsonPath('status', 'success');
            $createdId = (string) $create->json('data.id');
            $this->assertSame('top', $create->json('data.presentation_config.province_position'));
            $this->assertSame(1, $create->json('data.presentation_config.decimals'));
            $this->assertFalse($create->json('data.presentation_config.show_map'));

            // Walidata bisa mengubah desain tampilan tabel
            $update = $this->withSession($this->walidataSession())
                ->putJson("/api/v1/admin/datasets/{$createdId}", [
                    'presentation_config' => [
                        'layout' => 'region_by_year',
                        'default_tab' => 'table',
                        'province_position' => 'bottom',
                        'decimals' => 0,
                        'footnote' => 'Revisi catatan kaki',
                    ],
                ]);
            $update->assertOk()->assertJsonPath('data.presentation_config.decimals', 0);

            // Unduh template Excel (.xlsx) & baca records
            $tpl = $this->withSession($this->walidataSession())
                ->get("/api/v1/admin/datasets/{$createdId}/template?year=2025");
            $tpl->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', (string) $tpl->headers->get('Content-Type'));

            $this->withSession($this->walidataSession())
                ->getJson("/api/v1/admin/datasets/{$createdId}/records?year=2025")
                ->assertOk()
                ->assertJsonPath('status', 'success');
        } finally {
            if ($createdId) {
                DB::table('datasets')->where('id', $createdId)->delete();
                DatasetService::flushCache();
            }
        }
    }

    public function test_parse_uploaded_csv_handles_semicolon_and_indonesian_decimal_comma(): void
    {
        $dataset = DB::table('datasets')->where('slug', 'angka-konsumsi-ikan-kalbar')->first();
        $this->assertNotNull($dataset);
        $catCode = (string) (DB::table('categories')->where('dataset_id', $dataset->id)->value('code') ?? '');

        $csvContent = "region_code;region_name;year;category_code;value;status\r\n6100;Provinsi Kalimantan Barat;2025;{$catCode};45,67;final\r\n6171;Kota Pontianak;2025;{$catCode};1.234,5;provisional\r\n";
        $file = UploadedFile::fake()->createWithContent('upload_excel_indo.csv', $csvContent);

        $res = $this->withSession($this->walidataSession())
            ->post('/api/v1/admin/ingestion/parse-file', [
                'dataset_id' => (string) $dataset->id,
                'file' => $file,
            ], ['Accept' => 'application/json']);

        $res->assertOk()->assertJsonPath('status', 'success');
        $rows = $res->json('rows');
        $this->assertCount(2, $rows);
        $this->assertTrue($rows[0]['isValid']);
        $this->assertSame(45.67, $rows[0]['value']);
        $this->assertTrue($rows[1]['isValid']);
        $this->assertSame(1234.5, $rows[1]['value']);
    }

    public function test_parse_uploaded_xlsx_template_works(): void
    {
        $dataset = DatasetService::getDatasetBySlug('angka-konsumsi-ikan-kalbar');
        $this->assertNotNull($dataset);
        $regions = [['code' => '6100', 'name' => 'Provinsi Kalimantan Barat']];
        $xlsxBuffer = ExportService::generateTemplateXLSXBuffer($dataset, $regions, 2025);
        $this->assertNotEmpty($xlsxBuffer);
    }
}
