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

    /** Ekspor Excel Matriks siap cetak gaya BPS (Baris = Wilayah/Kategori, Kolom = Tahun/Kategori). */
    public static function generateMatrixXLSXBuffer(array $dataset, array $records, array $regions): string
    {
        $pres = \App\Support\TablePresentation::resolve($dataset);
        $provinceCode = (string) config('portal.provinceCode', '6100');
        $provinceName = (string) config('portal.provinceName', 'Provinsi Kalimantan Barat');
        $layout = $pres['layout'];
        $hasCategories = ! empty($dataset['has_categories']) && count($dataset['categories'] ?? []) > 0;
        $categories = $dataset['categories'] ?? [];

        $years = [];
        foreach ($records as $r) {
            $years[(int) $r['year']] = true;
        }
        $years = array_keys($years);
        sort($years);

        $regionNames = [$provinceCode => $provinceName];
        foreach ($regions as $reg) {
            $regionNames[(string) $reg['code']] = (string) $reg['name'];
        }
        foreach ($records as $r) {
            $code = (string) $r['region_code'];
            if (! isset($regionNames[$code])) {
                $regionNames[$code] = (string) ($r['region_name'] ?? $code);
            }
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tabel Statistik');

        $sheet->setCellValue('A1', $dataset['title']);
        $sheet->setCellValue('A2', 'Produsen Data: '.($dataset['organization']['name'] ?? '-').' | Satuan: '.($dataset['unit'] ?? '-').' | Frekuensi: '.ucfirst((string) ($dataset['frequency'] ?? 'tahunan')));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headerRow = 4;
        $dataStartRow = 5;

        if ($layout === 'category_by_year' && $hasCategories) {
            $headers = array_merge(['Kode', 'Kategori / Rincian'], array_map('strval', $years));
            $sheet->fromArray($headers, null, 'A'.$headerRow);

            $lookup = [];
            foreach ($records as $r) {
                if (($r['region_code'] ?? '') === $provinceCode || count($regions) === 0) {
                    $cc = (string) ($r['category_code'] ?? '');
                    $lookup[$cc][(int) $r['year']] = $r;
                }
            }
            $rowIdx = $dataStartRow;
            foreach ($categories as $cat) {
                $code = (string) $cat['code'];
                $row = [$code, (string) $cat['name']];
                foreach ($years as $yr) {
                    $rec = $lookup[$code][$yr] ?? null;
                    $row[] = $rec ? (float) $rec['value'] : '-';
                }
                $sheet->fromArray($row, null, 'A'.$rowIdx);
                $rowIdx++;
            }
        } elseif ($layout === 'region_by_category' && $hasCategories) {
            $targetYear = count($years) > 0 ? $years[count($years) - 1] : (int) now()->year;
            $sheet->setCellValue('A2', 'Tahun: '.$targetYear.' | Produsen Data: '.($dataset['organization']['name'] ?? '-').' | Satuan: '.($dataset['unit'] ?? '-'));
            $catCols = array_map(fn ($c) => $c['name'].' ('.$c['code'].')', $categories);
            $headers = array_merge(['Kode BPS', 'Kabupaten / Kota'], $catCols);
            $sheet->fromArray($headers, null, 'A'.$headerRow);

            $lookup = [];
            $presentCodes = [];
            foreach ($records as $r) {
                if ((int) $r['year'] !== $targetYear) {
                    continue;
                }
                $rc = (string) $r['region_code'];
                $cc = (string) ($r['category_code'] ?? '');
                $lookup[$rc][$cc] = $r;
                $presentCodes[$rc] = true;
            }
            $orderedCodes = self::orderRegionCodes(array_keys($presentCodes), $regionNames, $provinceCode, $pres['province_position']);
            $rowIdx = $dataStartRow;
            foreach ($orderedCodes as $rc) {
                $row = [$rc, $regionNames[$rc] ?? $rc];
                foreach ($categories as $cat) {
                    $rec = $lookup[$rc][(string) $cat['code']] ?? null;
                    $row[] = $rec ? (float) $rec['value'] : '-';
                }
                $sheet->fromArray($row, null, 'A'.$rowIdx);
                if ($rc === $provinceCode) {
                    $sheet->getStyle('A'.$rowIdx.':'.$sheet->getHighestColumn().$rowIdx)->getFont()->setBold(true);
                }
                $rowIdx++;
            }
        } else {
            // Default: region_by_year
            $defaultCat = $hasCategories ? ($categories[0]['code'] ?? null) : null;
            $headers = array_merge(['Kode BPS', 'Kabupaten / Kota'], array_map('strval', $years));
            $sheet->fromArray($headers, null, 'A'.$headerRow);

            $lookup = [];
            $presentCodes = [];
            foreach ($records as $r) {
                if ($defaultCat && ! empty($r['category_code']) && $r['category_code'] !== $defaultCat) {
                    continue;
                }
                $rc = (string) $r['region_code'];
                $lookup[$rc][(int) $r['year']] = $r;
                $presentCodes[$rc] = true;
            }
            $orderedCodes = self::orderRegionCodes(array_keys($presentCodes), $regionNames, $provinceCode, $pres['province_position']);
            $rowIdx = $dataStartRow;
            foreach ($orderedCodes as $rc) {
                $row = [$rc, $regionNames[$rc] ?? $rc];
                foreach ($years as $yr) {
                    $rec = $lookup[$rc][$yr] ?? null;
                    $row[] = $rec ? (float) $rec['value'] : '-';
                }
                $sheet->fromArray($row, null, 'A'.$rowIdx);
                if ($rc === $provinceCode) {
                    $sheet->getStyle('A'.$rowIdx.':'.$sheet->getHighestColumn().$rowIdx)->getFont()->setBold(true);
                }
                $rowIdx++;
            }
        }

        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle('A'.$headerRow.':'.$lastCol.$headerRow)->getFont()->setBold(true);
        if (! empty($pres['footnote'])) {
            $sheet->setCellValue('A'.($rowIdx + 1), 'Catatan: '.$pres['footnote']);
            $sheet->getStyle('A'.($rowIdx + 1))->getFont()->setItalic(true)->setSize(9);
        }
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $metaSheet = $spreadsheet->createSheet();
        $metaSheet->setTitle('Metadata SDI');
        $metaSheet->fromArray(['Properti', 'Nilai'], null, 'A1');
        $metaSheet->fromArray([
            ['Judul Tabel / Dataset', $dataset['title']],
            ['Produsen Data (OPD)', $dataset['organization']['name'] ?? '-'],
            ['Topik Urusan', $dataset['topic']['name'] ?? '-'],
            ['Satuan', $dataset['unit'] ?? '-'],
            ['Frekuensi', $dataset['frequency'] ?? '-'],
            ['Konsep Baku SDI', $dataset['metadataSDI']['concept'] ?? '-'],
            ['Definisi Operasional', $dataset['metadataSDI']['definition'] ?? '-'],
            ['Metode Perhitungan', $dataset['metadataSDI']['calculation_method'] ?? '-'],
            ['Tanggal Ekspor', now()->toIso8601String()],
        ], null, 'A2');

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    private static function orderRegionCodes(array $codes, array $names, string $provinceCode, string $provincePos): array
    {
        $hasProv = in_array($provinceCode, $codes, true);
        $others = array_values(array_filter($codes, fn ($c) => $c !== $provinceCode));
        sort($others, SORT_STRING);
        if (! $hasProv || $provincePos === 'hidden') {
            return $others;
        }

        return $provincePos === 'top' ? array_merge([$provinceCode], $others) : array_merge($others, [$provinceCode]);
    }

    /** Template Excel (.xlsx) untuk diunduh & diisi oleh operator OPD. */
    public static function generateTemplateXLSXBuffer(array $dataset, array $regions, int $year): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Data');

        $headers = ['region_code', 'region_name', 'year', 'category_code', 'value', 'status'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $cats = array_values(array_filter(array_map(fn ($c) => strtoupper(trim((string) ($c['code'] ?? ''))), $dataset['categories'] ?? [])));
        $rowIdx = 2;
        foreach ($regions as $r) {
            if (count($cats) > 0) {
                foreach ($cats as $catCode) {
                    $sheet->fromArray([(string) $r['code'], (string) $r['name'], $year, $catCode, '', 'provisional'], null, 'A'.$rowIdx);
                    $rowIdx++;
                }
            } else {
                $sheet->fromArray([(string) $r['code'], (string) $r['name'], $year, '', '', 'provisional'], null, 'A'.$rowIdx);
                $rowIdx++;
            }
        }
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan');
        $guide->fromArray([
            ['Dataset', $dataset['title'] ?? '-'],
            ['Satuan', $dataset['unit'] ?? '-'],
            ['Kolom Wajib', 'region_code, year, value'],
            ['Kolom Opsional', 'category_code (wajib jika dataset berkategori), status (final | provisional | estimasi)'],
            ['Catatan', 'Isi kolom value dengan angka (contoh: 45.6 atau 45,6). Baris dengan value kosong akan diabaikan saat upload.'],
        ], null, 'A1');

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    /** Parse file unggahan Excel (.xlsx/.xls) atau CSV (auto-detect delimiter ; / ,) menjadi array baris mentah. */
    public static function parseUploadedSpreadsheet(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        } else {
            $raw = (string) file_get_contents($filePath);
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
            $firstLine = strtok($raw, "\r\n") ?: '';
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            $rows = [];
            $handle = fopen('php://temp', 'r+');
            fwrite($handle, $raw);
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (count($data) === 1 && trim((string) $data[0]) === '') {
                    continue;
                }
                $rows[] = $data;
            }
            fclose($handle);
        }

        if (count($rows) < 2) {
            return ['ok' => false, 'message' => 'Berkas kosong atau hanya berisi header.'];
        }

        $aliases = [
            'region_code' => 'region_code', 'kode_bps' => 'region_code', 'kode_wilayah' => 'region_code', 'kode' => 'region_code',
            'region_name' => 'region_name', 'nama_wilayah' => 'region_name', 'wilayah' => 'region_name',
            'year' => 'year', 'tahun' => 'year',
            'category_code' => 'category_code', 'kategori' => 'category_code', 'category' => 'category_code',
            'value' => 'value', 'nilai' => 'value',
            'status' => 'status', 'status_data' => 'status',
        ];

        $header = $rows[0];
        $idx = [];
        foreach ($header as $i => $col) {
            $key = strtolower(preg_replace('/\s+/', '_', trim((string) $col)) ?? '');
            if (isset($aliases[$key])) {
                $idx[$aliases[$key]] = $i;
            }
        }
        $missing = array_values(array_filter(['region_code', 'year', 'value'], fn ($k) => ! isset($idx[$k])));
        if (count($missing) > 0) {
            return ['ok' => false, 'message' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Gunakan template resmi.'];
        }

        $records = [];
        foreach (array_slice($rows, 1) as $lineIdx => $r) {
            $valRaw = trim((string) ($r[$idx['value']] ?? ''));
            if ($valRaw === '') {
                continue; // lewati baris template yang sengaja dikosongkan
            }
            // Normalisasi angka lokal Indonesia: "1.234,56" -> "1234.56", "45,6" -> "45.6"
            if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $valRaw)) {
                $valNormalized = str_replace(['.', ','], ['', '.'], $valRaw);
            } elseif (preg_match('/^-?\d+,\d+$/', $valRaw)) {
                $valNormalized = str_replace(',', '.', $valRaw);
            } else {
                $valNormalized = $valRaw;
            }

            $records[] = [
                'line' => $lineIdx + 2,
                'region_code' => trim((string) ($r[$idx['region_code']] ?? '')),
                'region_name' => isset($idx['region_name']) ? trim((string) ($r[$idx['region_name']] ?? '')) : '',
                'year' => trim((string) ($r[$idx['year']] ?? '')),
                'category_code' => isset($idx['category_code']) ? trim((string) ($r[$idx['category_code']] ?? '')) : '',
                'value' => $valNormalized,
                'status' => isset($idx['status']) ? trim((string) ($r[$idx['status']] ?? '')) : 'provisional',
            ];
        }

        if (count($records) === 0) {
            return ['ok' => false, 'message' => 'Tidak ada baris yang memiliki nilai pada kolom value/nilai.'];
        }

        return ['ok' => true, 'records' => $records];
    }
}
