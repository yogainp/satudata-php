<?php

namespace App\Support;

class IngestionValidator
{
    public const MAX_ROWS = 5000;

    public const MAX_BODY_BYTES = 2097152;

    public const MIN_YEAR = 2010;

    public const MAX_YEAR = 2035;

    public const ALLOWED_STATUSES = ['final', 'provisional', 'estimasi'];

    private static function toFiniteNumber(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }
        if (is_string($value) && trim($value) !== '' && is_numeric($value)) {
            $num = (float) $value;

            return is_finite($num) ? $num : null;
        }

        return null;
    }

    private static function normalizeStatus(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return 'provisional';
        }
        if (! is_string($value)) {
            return null;
        }
        $normalized = strtolower(trim($value));

        return in_array($normalized, self::ALLOWED_STATUSES, true) ? $normalized : null;
    }

    public static function parseRow(mixed $raw, int $rowNumber): array
    {
        if (! is_array($raw) || array_is_list($raw)) {
            return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: format baris tidak valid."];
        }

        $regionCode = is_string($raw['region_code'] ?? null) ? trim($raw['region_code']) : '';
        if ($regionCode === '') {
            return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: region_code wajib diisi."];
        }

        $year = self::toFiniteNumber($raw['year'] ?? null);
        if ($year === null || floor($year) != $year || $year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            $rawYear = is_scalar($raw['year'] ?? null) ? (string) ($raw['year'] ?? '') : '';

            return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: tahun '{$rawYear}' tidak valid (rentang ".self::MIN_YEAR.'-'.self::MAX_YEAR.').'];
        }

        $value = self::toFiniteNumber($raw['value'] ?? null);
        if ($value === null) {
            $rawVal = is_scalar($raw['value'] ?? null) ? (string) ($raw['value'] ?? '') : '';

            return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: nilai '{$rawVal}' bukan angka yang valid."];
        }

        $status = self::normalizeStatus($raw['status'] ?? null);
        if ($status === null) {
            $rawStatus = is_scalar($raw['status'] ?? null) ? (string) ($raw['status'] ?? '') : '';

            return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: status '{$rawStatus}' tidak valid (final|provisional|estimasi)."];
        }

        $categoryCode = null;
        if (isset($raw['category_code']) && $raw['category_code'] !== '') {
            if (! is_string($raw['category_code'])) {
                return ['rowNumber' => $rowNumber, 'record' => null, 'error' => "Baris {$rowNumber}: category_code harus berupa teks atau null."];
            }
            $trimmed = strtoupper(trim($raw['category_code']));
            $categoryCode = $trimmed === '' ? null : $trimmed;
        }

        return [
            'rowNumber' => $rowNumber,
            'record' => [
                'region_code' => $regionCode,
                'year' => (int) $year,
                'category_code' => $categoryCode,
                'value' => $value,
                'status' => $status,
            ],
            'error' => null,
        ];
    }

    public static function validatePayload(mixed $input): array
    {
        if (! is_array($input) || array_is_list($input)) {
            return ['ok' => false, 'code' => 'invalid_payload', 'message' => 'Body request harus berupa objek JSON.'];
        }
        $datasetId = is_string($input['dataset_id'] ?? null) ? trim($input['dataset_id']) : '';
        if ($datasetId === '') {
            return ['ok' => false, 'code' => 'invalid_payload', 'message' => 'dataset_id wajib diisi.'];
        }
        if (! isset($input['records']) || ! is_array($input['records']) || ! array_is_list($input['records'])) {
            return ['ok' => false, 'code' => 'invalid_payload', 'message' => 'records wajib berupa array.'];
        }
        if (count($input['records']) === 0) {
            return ['ok' => false, 'code' => 'no_records', 'message' => 'Tidak ada baris data yang dikirim.'];
        }
        if (count($input['records']) > self::MAX_ROWS) {
            return ['ok' => false, 'code' => 'too_many_rows', 'message' => 'Terlalu banyak baris: '.count($input['records']).' (maksimum '.self::MAX_ROWS.' per request).'];
        }

        $filename = (is_string($input['filename'] ?? null) && trim($input['filename']) !== '')
            ? mb_substr(trim($input['filename']), 0, 300)
            : 'upload_tidy_data.csv';

        $rows = [];
        foreach ($input['records'] as $i => $row) {
            $rows[] = self::parseRow($row, $i + 1);
        }

        return [
            'ok' => true,
            'payload' => [
                'datasetId' => $datasetId,
                'filename' => $filename,
                'rows' => $rows,
            ],
        ];
    }
}
