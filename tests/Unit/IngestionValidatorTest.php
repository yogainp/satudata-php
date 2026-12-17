<?php

namespace Tests\Unit;

use App\Support\IngestionValidator;
use PHPUnit\Framework\TestCase;

class IngestionValidatorTest extends TestCase
{
    public function test_valid_payload_is_accepted_and_normalized(): void
    {
        $res = IngestionValidator::validatePayload([
            'dataset_id' => 'angka-konsumsi-ikan-kalbar',
            'filename' => 'ikan_2025.csv',
            'records' => [
                [
                    'region_code' => ' 6100 ',
                    'year' => '2025',
                    'category_code' => ' p0 ',
                    'value' => '45.67',
                    'status' => 'FINAL',
                ],
            ],
        ]);

        $this->assertTrue($res['ok']);
        $row = $res['payload']['rows'][0];
        $this->assertNull($row['error']);
        $this->assertSame('6100', $row['record']['region_code']);
        $this->assertSame(2025, $row['record']['year']);
        $this->assertSame('P0', $row['record']['category_code']);
        $this->assertSame(45.67, $row['record']['value']);
        $this->assertSame('final', $row['record']['status']);
    }

    public function test_rejects_empty_records_and_invalid_fields(): void
    {
        $empty = IngestionValidator::validatePayload([
            'dataset_id' => 'test',
            'records' => [],
        ]);
        $this->assertFalse($empty['ok']);
        $this->assertSame('no_records', $empty['code']);

        $badYear = IngestionValidator::parseRow([
            'region_code' => '6100',
            'year' => 1990,
            'value' => 10,
        ], 1);
        $this->assertNull($badYear['record']);
        $this->assertStringContainsString('tahun', (string) $badYear['error']);

        $badStatus = IngestionValidator::parseRow([
            'region_code' => '6100',
            'year' => 2024,
            'value' => 10,
            'status' => 'invalid_status',
        ], 2);
        $this->assertNull($badStatus['record']);
        $this->assertStringContainsString('status', (string) $badStatus['error']);

        $badValue = IngestionValidator::parseRow([
            'region_code' => '6100',
            'year' => 2024,
            'value' => 'bukan-angka',
        ], 3);
        $this->assertNull($badValue['record']);
        $this->assertStringContainsString('bukan angka', (string) $badValue['error']);
    }
}
