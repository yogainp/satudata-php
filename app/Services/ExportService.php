<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportService
{
    private static function exportStatus(array $r, bool $capitalized): string
    {
        $status = $r['status'] ?? 'final';
        if ($status !== 'final') {
            $label = $capitalized ? ucfirst($status) : $status;

            return '** '.$label;
        }

        return $capitalized ? 'Final' : 'final';
    }

    public static function generateCSVContent(array $dataset, array $records): string
    {
        $unitSlug = strtolower(preg_replace('/[\s\/]/', '_', (string) $dataset['unit']));
        $hasCats = ! empty($dataset['has_categories']);
        $headers = ['kode_bps', 'nama_wilayah', 'tahun'];
        if ($hasCats) {
            $headers[] = 'kategori';
        }
        $headers[] = 'nilai_'.$unitSlug;
        $headers[] = 'satuan';
        $headers[] = 'status';

        $lines = [implode(',', $headers)];
        foreach ($records as $r) {
            $row = [
                $r['region_code'],
                '"'.($r['region_name'] ?? $r['region_code']).'"',
                $r['year'],
            ];
            if ($hasCats) {
                $row[] = '"'.($r['category_code'] ?? '').'"';
            }
            $row[] = $r['value'];
            $row[] = '"'.$dataset['unit'].'"';
            $row[] = '"'.self::exportStatus($r, false).'"';
            $lines[] = implode(',', $row);
        }

        return implode("\r\n", $lines);
    }

    public static function generateXLSXBuffer(array $dataset, array $records): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tidy Data Kalbar');

        $headers = ['Kode BPS', 'Nama Wilayah', 'Tahun'];
        if (! empty($dataset['has_categories'])) {
            $headers[] = 'Kategori / Disagregasi';
        }
        $headers[] = 'Nilai ('.$dataset['unit'].')';
        $headers[] = 'Satuan';
        $headers[] = 'Status';
        $sheet->fromArray($headers, null, 'A1');

        $rowIndex = 2;
        foreach ($records as $r) {
            $row = [
                $r['region_code'],
                $r['region_name'] ?? $r['region_code'],
                $r['year'],
            ];
            if (! empty($dataset['has_categories'])) {
                $row[] = $r['category_code'] ?: '-';
            }
            $row[] = $r['value'];
            $row[] = $dataset['unit'];
            $row[] = self::exportStatus($r, true);
            $sheet->fromArray($row, null, 'A'.$rowIndex);
            $rowIndex++;
        }

        $metaSheet = $spreadsheet->createSheet();
        $metaSheet->setTitle('Metadata SDI');
        $metaSheet->fromArray(['Properti', 'Nilai'], null, 'A1');
        $metaRows = [
            ['Judul Dataset', $dataset['title']],
            ['Produsen Data (OPD)', $dataset['organization']['name'] ?? '-'],
            ['Topik Urusan', $dataset['topic']['name'] ?? '-'],
            ['Satuan', $dataset['unit']],
            ['Frekuensi', $dataset['frequency']],
            ['Polaritas', $dataset['polarity']],
            ['Konsep Baku SDI', $dataset['metadataSDI']['concept'] ?? '-'],
            ['Definisi Operasional', $dataset['metadataSDI']['definition'] ?? '-'],
            ['Metode Perhitungan', $dataset['metadataSDI']['calculation_method'] ?? '-'],
            ['Interpretasi Publik', $dataset['metadataSDI']['interpretation'] ?? '-'],
            ['Hak Akses', $dataset['metadataSDI']['access_level'] ?? 'Publik'],
            ['Tanggal Ekspor', now()->toIso8601String()],
        ];
        $metaSheet->fromArray($metaRows, null, 'A2');

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        return $content;
    }
}
