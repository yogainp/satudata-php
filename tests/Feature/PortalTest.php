<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalTest extends TestCase
{
    public function test_home_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Akses Cepat Data Kalimantan Barat');
    }

    public function test_catalog_page_renders(): void
    {
        $this->get('/dataset')->assertOk()->assertSee('Katalog Dataset Kalimantan Barat');
    }

    public function test_dataset_detail_renders_with_chart_and_narrative(): void
    {
        $this->get('/dataset/angka-konsumsi-ikan-kalbar')
            ->assertOk()
            ->assertSee('Angka Konsumsi Ikan Kalimantan Barat')
            ->assertSee('Ringkasan Analisis Data');
    }

    public function test_analytics_hub_and_story_render(): void
    {
        $this->get('/analisis')->assertOk()->assertSee('Analisis &amp; Visualisasi', false);
        $this->get('/analisis/panel-perkebunan')->assertOk()->assertSee('Panel Perkebunan Kalbar');
    }

    public function test_release_calendar_renders(): void
    {
        $this->get('/jadwal-rilis')->assertOk()->assertSee('Jadwal Rilis Data Provinsi Kalimantan Barat');
    }

    public function test_public_datasets_api_returns_seed_data(): void
    {
        $response = $this->getJson('/api/v1/datasets');
        $response->assertOk()->assertJsonPath('status', 'success');
        $this->assertGreaterThan(50, $response->json('total'));
    }

    public function test_dataset_detail_api(): void
    {
        $this->getJson('/api/v1/datasets/angka-konsumsi-ikan-kalbar')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.slug', 'angka-konsumsi-ikan-kalbar');
    }

    public function test_search_api_returns_matches_and_empty_for_unknown(): void
    {
        $this->getJson('/api/v1/search?q=ikan')->assertOk()->assertJsonPath('status', 'success');
        $this->assertGreaterThan(0, $this->getJson('/api/v1/search?q=ikan')->json('total'));
        $this->assertSame(0, $this->getJson('/api/v1/search?q=zzzznotfound')->json('total'));
    }

    public function test_ckan_package_search_and_show(): void
    {
        $this->getJson('/api/3/action/package_search?rows=2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'result.results');

        $this->getJson('/api/3/action/package_show?id=angka-konsumsi-ikan-kalbar')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.name', 'angka-konsumsi-ikan-kalbar');
    }

    public function test_admin_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login?callbackUrl=%2Fadmin');
        $this->getJson('/api/v1/import-logs')->assertStatus(401);
    }
}
