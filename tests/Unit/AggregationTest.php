<?php

namespace Tests\Unit;

use App\Support\Aggregation;
use App\Support\Format;
use PHPUnit\Framework\TestCase;

class AggregationTest extends TestCase
{
    private function rec(array $overrides): array
    {
        return array_merge([
            'id' => 1,
            'dataset_id' => 'ds',
            'region_code' => '6100',
            'region_name' => 'Kalimantan Barat',
            'category_id' => null,
            'category_code' => null,
            'year' => 2024,
            'period_type' => 'tahunan',
            'period_value' => null,
            'period_label' => '2024',
            'value' => 10,
            'status' => 'final',
        ], $overrides);
    }

    public function test_province_only_uses_official_province_record(): void
    {
        $records = [
            $this->rec(['region_code' => '6100', 'year' => 2023, 'value' => 40]),
            $this->rec(['region_code' => '6100', 'year' => 2024, 'value' => 50]),
            $this->rec(['region_code' => '6101', 'year' => 2024, 'value' => 99]),
        ];
        $metrics = Aggregation::computeAggregatedMetrics($records, '%', 'province_only', ['provinceCode' => '6100', 'provinceName' => 'Kalimantan Barat']);
        $this->assertSame(50.0, (float) $metrics['latestRecord']['value']);
        $this->assertSame(10.0, (float) $metrics['deltaYoY']);
    }

    public function test_sum_aggregates_kabkota_when_province_missing(): void
    {
        $records = [
            $this->rec(['region_code' => '6101', 'year' => 2023, 'value' => 10]),
            $this->rec(['region_code' => '6102', 'year' => 2023, 'value' => 15]),
            $this->rec(['region_code' => '6101', 'year' => 2024, 'value' => 20]),
            $this->rec(['region_code' => '6102', 'year' => 2024, 'value' => 30]),
        ];
        $metrics = Aggregation::computeAggregatedMetrics($records, 'Ton', 'sum', ['provinceCode' => '6100', 'provinceName' => 'Kalimantan Barat']);
        $this->assertSame(50.0, (float) $metrics['latestRecord']['value']);
        $this->assertSame(25.0, (float) $metrics['previousRecord']['value']);
        $this->assertSame(100.0, (float) $metrics['deltaYoY']);
    }

    public function test_series_preserves_gap_years_as_null(): void
    {
        $records = [
            $this->rec(['region_code' => '6100', 'year' => 2020, 'value' => 10]),
            $this->rec(['region_code' => '6100', 'year' => 2022, 'value' => 30]),
        ];
        $series = Aggregation::computeAggregatedSeries($records, 'province_only', ['provinceCode' => '6100', 'provinceName' => 'Kalimantan Barat']);
        $this->assertSame([2020, 2021, 2022], array_column($series, 'year'));
        $this->assertSame(10.0, $series[0]['value']);
        $this->assertNull($series[1]['value']);
        $this->assertSame(30.0, $series[2]['value']);
    }

    public function test_category_metrics_scopes_to_category(): void
    {
        $records = [
            $this->rec(['region_code' => '6100', 'year' => 2024, 'value' => 100, 'category_code' => 'P0']),
            $this->rec(['region_code' => '6100', 'year' => 2024, 'value' => 500, 'category_code' => 'P1']),
        ];
        $metrics = Aggregation::computeCategoryMetrics($records, 'Jiwa', 'province_only', ['provinceCode' => '6100', 'provinceName' => 'Kalimantan Barat'], 'P1');
        $this->assertSame(500.0, (float) $metrics['latestRecord']['value']);
    }

    public function test_number_and_clean_title_formatting(): void
    {
        $this->assertSame('1.234,5', Format::number(1234.5, 2));
        $this->assertSame('-', Format::number(null));
        $this->assertSame('+2,5%', Format::delta(2.5));
        $this->assertStringNotContainsString('2025', Format::cleanTitle('Jumlah Sekolah Tahun 2025'));
    }
}
