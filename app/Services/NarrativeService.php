<?php

namespace App\Services;

use App\Support\Format;
use Illuminate\Support\Facades\Http;

class NarrativeService
{
    /** Port ContextBuilder.ts — fakta numerik murni dari dataset. */
    public static function buildAnalyticsContext(array $dataset, ?string $categoryCode = null): array
    {
        $records = $dataset['records'] ?? [];
        $categories = $dataset['categories'] ?? [];
        $provinceCode = (string) config('portal.provinceCode');

        $targetCategoryCode = $categoryCode ?: ((! empty($dataset['has_categories']) && count($categories) > 0) ? $categories[0]['code'] : null);

        $relevantRecords = $targetCategoryCode
            ? array_values(array_filter($records, fn ($r) => ($r['category_code'] ?? null) === $targetCategoryCode))
            : $records;

        if ($targetCategoryCode && count($categories) > 0) {
            if (count($relevantRecords) === 0) {
                $hasAnyTagged = false;
                foreach ($records as $r) {
                    if (! empty($r['category_code'])) {
                        $hasAnyTagged = true;
                        break;
                    }
                }
                if (! $hasAnyTagged) {
                    $relevantRecords = $records;
                }
            } elseif (($categories[0]['code'] ?? null) === $targetCategoryCode) {
                $matchedYears = [];
                foreach ($relevantRecords as $r) {
                    $matchedYears[(int) $r['year']] = true;
                }
                $unassigned = [];
                foreach ($records as $r) {
                    if (empty($r['category_code']) && ! isset($matchedYears[(int) $r['year']])) {
                        $unassigned[] = $r;
                    }
                }
                if (count($unassigned) > 0) {
                    $relevantRecords = array_merge($relevantRecords, $unassigned);
                    usort($relevantRecords, fn ($a, $b) => $a['year'] <=> $b['year']);
                }
            }
        }

        $dataAvailable = count($relevantRecords) > 0;
        $unavailableReason = $dataAvailable
            ? null
            : (count($records) === 0 ? 'Dataset belum memiliki record data.' : 'Tidak ada record pada kategori yang dipilih.');

        $years = [];
        foreach ($relevantRecords as $r) {
            $years[(int) $r['year']] = true;
        }
        $years = array_keys($years);
        sort($years);
        $latestYear = $years[count($years) - 1] ?? 0;
        $previousYear = count($years) > 1 ? $years[count($years) - 2] : $latestYear - 1;

        $historicalTrend = [];
        foreach ($years as $yr) {
            $rec = null;
            foreach ($relevantRecords as $r) {
                if (($r['region_code'] ?? null) === $provinceCode && (int) $r['year'] === $yr) {
                    $rec = $r;
                    break;
                }
            }
            $historicalTrend[] = ['year' => $yr, 'value' => $rec ? (float) $rec['value'] : 0];
        }

        $latestProvRec = null;
        $prevProvRec = null;
        foreach ($relevantRecords as $r) {
            if (($r['region_code'] ?? null) === $provinceCode) {
                if ($latestProvRec === null && (int) $r['year'] === $latestYear) {
                    $latestProvRec = $r;
                }
                if ($prevProvRec === null && (int) $r['year'] === $previousYear) {
                    $prevProvRec = $r;
                }
            }
        }

        $latestProvValue = $latestProvRec ? (float) $latestProvRec['value'] : 0.0;
        $prevProvValue = $prevProvRec ? (float) $prevProvRec['value'] : $latestProvValue;

        $categoryObj = null;
        if ($targetCategoryCode) {
            foreach ($categories as $c) {
                if (($c['code'] ?? null) === $targetCategoryCode) {
                    $categoryObj = $c;
                    break;
                }
            }
        }
        $displayTitle = $categoryObj ? $dataset['title'].' - '.$categoryObj['name'] : $dataset['title'];

        $deltaYoY = $prevProvValue != 0.0 ? (($latestProvValue - $prevProvValue) / $prevProvValue) * 100 : 0.0;
        $absDeltaYoY = abs($latestProvValue - $prevProvValue);
        $polarity = $dataset['polarity'] ?? 'positive';
        $isImprovement = $polarity === 'negative' ? $deltaYoY < 0 : $deltaYoY > 0;

        $kabYears = [];
        foreach ($relevantRecords as $r) {
            if (($r['region_code'] ?? null) !== $provinceCode) {
                $kabYears[(int) $r['year']] = true;
            }
        }
        $kabYears = array_keys($kabYears);
        sort($kabYears);
        $kabYear = count($kabYears) > 0 ? $kabYears[count($kabYears) - 1] : $latestYear;
        $kabRecords = array_values(array_filter($relevantRecords, fn ($r) => ($r['region_code'] ?? null) !== $provinceCode && (int) $r['year'] === $kabYear));
        usort($kabRecords, fn ($a, $b) => ($b['value'] ?? 0) <=> ($a['value'] ?? 0));

        $highestRegion = count($kabRecords) > 0 ? [
            'code' => $kabRecords[0]['region_code'],
            'name' => $kabRecords[0]['region_name'] ?? $kabRecords[0]['region_code'],
            'value' => (float) $kabRecords[0]['value'],
        ] : null;
        $lowestRegion = count($kabRecords) > 0 ? [
            'code' => $kabRecords[count($kabRecords) - 1]['region_code'],
            'name' => $kabRecords[count($kabRecords) - 1]['region_name'] ?? $kabRecords[count($kabRecords) - 1]['region_code'],
            'value' => (float) $kabRecords[count($kabRecords) - 1]['value'],
        ] : null;
        $disparityGap = ($highestRegion && $lowestRegion) ? abs($highestRegion['value'] - $lowestRegion['value']) : 0.0;

        $aboveAverageCount = count(array_filter($kabRecords, fn ($r) => (float) $r['value'] > $latestProvValue));
        $totalKabKota = count($kabRecords);

        return [
            'datasetTitle' => $displayTitle,
            'unit' => $dataset['unit'] ?? '',
            'polarity' => $polarity,
            'latestYear' => $latestYear,
            'previousYear' => $previousYear,
            'latestProvValue' => $latestProvValue,
            'prevProvValue' => $prevProvValue,
            'deltaYoY' => $deltaYoY,
            'absDeltaYoY' => $absDeltaYoY,
            'isImprovement' => $isImprovement,
            'highestRegion' => $highestRegion,
            'lowestRegion' => $lowestRegion,
            'disparityGap' => $disparityGap,
            'aboveAverageCount' => $aboveAverageCount,
            'belowAverageCount' => $totalKabKota - $aboveAverageCount,
            'totalKabKota' => $totalKabKota,
            'historicalTrend' => $historicalTrend,
            'dataAvailable' => $dataAvailable,
            'unavailableReason' => $unavailableReason,
        ];
    }

    public static function generateRuleBasedNarrative(array $ctx, string $tone = 'executive'): array
    {
        if (! $ctx['dataAvailable']) {
            return [
                'headline' => 'N/A — Data '.$ctx['datasetTitle'].' belum tersedia',
                'narrative_body' => 'N/A. '.($ctx['unavailableReason'] ?? 'Tidak ada record data yang dapat diagregasi.').' Narasi dan angka tidak disusun sampai record tersedia.',
                'key_takeaways' => ['N/A — data belum tersedia', 'Tidak ada angka agregat yang ditampilkan', 'Menunggu record terverifikasi'],
                'provider' => 'rule_engine',
                'generated_at' => now()->toIso8601String(),
            ];
        }

        $portalName = config('portal.name');
        $shortName = config('portal.shortName');
        $provinceName = config('portal.provinceName');
        $regionScopeLabel = config('portal.regionScopeLabel');
        $capitalName = config('portal.capitalName');
        $managedBy = config('portal.managedBy');

        $deltaStr = ($ctx['deltaYoY'] > 0 ? '+' : '').number_format($ctx['deltaYoY'], 2, '.', '').'%';
        $statusWord = $ctx['isImprovement'] ? 'membaik' : 'mengalami tekanan';
        $trendWord = $ctx['deltaYoY'] > 0 ? 'kenaikan' : 'penurunan';
        $highestName = preg_replace('/Kabupaten |Kota /', '', $ctx['highestRegion']['name'] ?? '') ?: 'Daerah Tertinggi';
        $lowestName = preg_replace('/Kabupaten |Kota /', '', $ctx['lowestRegion']['name'] ?? '') ?: 'Daerah Terendah';
        $unit = $ctx['unit'];

        $headline = '';
        $narrativeBody = '';
        $keyTakeaways = [];

        if ($tone === 'executive') {
            $headline = "Capaian {$ctx['datasetTitle']} {$shortName} tahun {$ctx['latestYear']} berada di angka ".Format::number($ctx['latestProvValue'], 2)." {$unit} ({$deltaStr} YoY), dengan tren kinerja {$statusWord}.";
            $narrativeBody = "Secara agregat provinsi, indikator {$ctx['datasetTitle']} membukukan capaian ".Format::number($ctx['latestProvValue'], 2)." {$unit} pada periode {$ctx['latestYear']}, bergeser {$deltaStr} dibandingkan periode {$ctx['previousYear']} (".Format::number($ctx['prevProvValue'], 2)." {$unit}). Dinamika ini mencerminkan tren {$statusWord} terhadap target perencanaan pembangunan daerah.\n\n"
                ."Pada tingkat daerah, terdapat selisih capaian sebesar ".Format::number($ctx['disparityGap'], 2)." {$unit} antara {$regionScopeLabel}. Capaian tertinggi dicatatkan oleh {$highestName} (".Format::number($ctx['highestRegion']['value'] ?? 0, 2)." {$unit}), sedangkan capaian terendah berada di {$lowestName} (".Format::number($ctx['lowestRegion']['value'] ?? 0, 2)." {$unit}). Sebanyak {$ctx['aboveAverageCount']} daerah berada di atas rata-rata provinsi dan {$ctx['belowAverageCount']} daerah berada di bawah rata-rata, menegaskan perlunya program terarah bagi daerah yang memerlukan peningkatan capaian.";
            $keyTakeaways = [
                "Pertumbuhan tahunan mencatatkan {$deltaStr} YoY ({$statusWord}).",
                "Ketimpangan wilayah sebesar ".Format::number($ctx['disparityGap'], 2)." {$unit} antara {$highestName} vs {$lowestName}.",
                "{$ctx['belowAverageCount']} dari {$regionScopeLabel} memerlukan peningkatan capaian program.",
            ];
        } elseif ($tone === 'journalist') {
            $headline = "Rilis Resmi: {$ctx['datasetTitle']} {$shortName} Capai ".Format::number($ctx['latestProvValue'], 2)." {$unit}, {$highestName} Pimpin Capaian Tertinggi.";
            $narrativeBody = mb_strtoupper($capitalName)." — {$managedBy} mencatatkan capaian {$ctx['datasetTitle']} sebesar ".Format::number($ctx['latestProvValue'], 2)." {$unit} pada akhir periode {$ctx['latestYear']}. Capaian ini menunjukkan {$trendWord} sebesar {$deltaStr} dari posisi tahun {$ctx['previousYear']}.\n\n"
                ."Berdasarkan data {$regionScopeLabel}, {$highestName} menempati peringkat teratas se-".preg_replace('/^Provinsi /', '', $provinceName)." dengan torehan ".Format::number($ctx['highestRegion']['value'] ?? 0, 2)." {$unit}. Sementara itu, {$lowestName} berada di posisi terendah dengan ".Format::number($ctx['lowestRegion']['value'] ?? 0, 2)." {$unit}, menciptakan selisih capaian sebesar ".Format::number($ctx['disparityGap'], 2)." {$unit}.";
            $keyTakeaways = [
                "Capaian terkini {$shortName}: ".Format::number($ctx['latestProvValue'], 2)." {$unit} ({$deltaStr} YoY).",
                "Puncak capaian wilayah berada di {$highestName}.",
                "Rentang selisih antardaerah mencapai ".Format::number($ctx['disparityGap'], 2)." {$unit}.",
            ];
        } else {
            $headline = "Tahukah Kamu? Angka {$ctx['datasetTitle']} di {$provinceName} saat ini adalah ".Format::number($ctx['latestProvValue'], 2)." {$unit}, kondisinya {$statusWord}!";
            $narrativeBody = "Halo Warga {$shortName}! Data terbaru tahun {$ctx['latestYear']} menunjukkan bahwa rata-rata {$ctx['datasetTitle']} di provinsi kita mencapai ".Format::number($ctx['latestProvValue'], 2)." {$unit}. Jika dibandingkan dengan tahun {$ctx['previousYear']}, angka ini mengalami {$trendWord} sekitar {$deltaStr}, yang artinya situasi secara umum {$statusWord}.\n\n"
                ."Jika kita lihat per daerah, {$highestName} memiliki angka tertinggi yaitu ".Format::number($ctx['highestRegion']['value'] ?? 0, 2)." {$unit}. Sedangkan {$lowestName} berada di angka ".Format::number($ctx['lowestRegion']['value'] ?? 0, 2)." {$unit}. Mari bersama-sama kawal pembangunan agar setiap kabupaten dan kota di {$shortName} makin merata!";
            $keyTakeaways = [
                "Rata-rata warga {$shortName}: ".Format::number($ctx['latestProvValue'], 2)." {$unit}.",
                "Tren tahunan dinilai {$statusWord} ({$deltaStr}).",
                "Daerah tertinggi: {$highestName}, daerah terendah: {$lowestName}.",
            ];
        }

        return [
            'headline' => $headline,
            'narrative_body' => $narrativeBody,
            'key_takeaways' => $keyTakeaways,
            'provider' => 'rule_engine',
            'generated_at' => now()->toIso8601String(),
            'portal_name' => $portalName,
        ];
    }

    /** Port AiProviderFactory: rule-based default, Gemini hanya untuk admin + API key. */
    public static function generateNarrative(array $ctx, string $tone = 'executive', bool $allowLlm = false): array
    {
        $geminiKey = config('services.gemini.api_key');
        if (! $ctx['dataAvailable'] || ! $geminiKey || ! $allowLlm) {
            return self::generateRuleBasedNarrative($ctx, $tone);
        }

        try {
            $polarityNote = $ctx['polarity'] === 'negative' ? 'penurunan angka adalah kabar baik/membaik' : 'peningkatan angka adalah kabar baik/membaik';
            $prompt = "Anda adalah analis data senior dan data storyteller untuk Portal Resmi Satu Data Kalimantan Barat.\nTugas Anda adalah membuat analisis naratif cerdas berdasarkan fakta statistik numerik berikut:\n\n[FAKTA DATA]\n"
                ."- Indikator: {$ctx['datasetTitle']}\n- Satuan: {$ctx['unit']}\n- Polaritas: {$ctx['polarity']} (Artinya: {$polarityNote})\n"
                ."- Capaian Terkini ({$ctx['latestYear']}): {$ctx['latestProvValue']} {$ctx['unit']}\n- Capaian Sebelumnya ({$ctx['previousYear']}): {$ctx['prevProvValue']} {$ctx['unit']}\n"
                ."- Perubahan YoY: ".number_format($ctx['deltaYoY'], 2, '.', '')."% (Status: ".($ctx['isImprovement'] ? 'MEMBAIK' : 'TERTEKAN').")\n"
                ."- Wilayah Tertinggi: ".($ctx['highestRegion']['name'] ?? '-')." (".($ctx['highestRegion']['value'] ?? 0)." {$ctx['unit']})\n"
                ."- Wilayah Terendah: ".($ctx['lowestRegion']['name'] ?? '-')." (".($ctx['lowestRegion']['value'] ?? 0)." {$ctx['unit']})\n"
                ."- Kesenjangan Disparitas Wilayah: ".number_format($ctx['disparityGap'], 2, '.', '')." {$ctx['unit']}\n"
                ."- Daerah di Atas Rerata: {$ctx['aboveAverageCount']} dari {$ctx['totalKabKota']} Kab/Kota\n\n"
                ."[NADA / TONE]: ".strtoupper($tone)."\n\n"
                ."Mohon balas HANYA dengan format JSON valid berikut (tanpa markdown code fences):\n{\n  \"headline\": \"1 kalimat ringkasan eksekutif instan\",\n  \"narrative_body\": \"2 paragraf narasi analitis komprehensif membandingkan tren waktu dan disparitas wilayah\",\n  \"key_takeaways\": [\"Poin kunci 1\", \"Poin kunci 2\", \"Poin kunci 3\"]\n}";

            $response = Http::timeout(30)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key='.$geminiKey,
                [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['temperature' => 0.3, 'responseMimeType' => 'application/json'],
                ]
            );
            if ($response->successful()) {
                $rawText = $response->json('candidates.0.content.parts.0.text');
                if ($rawText) {
                    $parsed = json_decode($rawText, true);
                    if (is_array($parsed) && isset($parsed['headline'], $parsed['narrative_body'])) {
                        return [
                            'headline' => $parsed['headline'],
                            'narrative_body' => $parsed['narrative_body'],
                            'key_takeaways' => $parsed['key_takeaways'] ?? [],
                            'provider' => 'gemini_ai',
                            'generated_at' => now()->toIso8601String(),
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return self::generateRuleBasedNarrative($ctx, $tone);
    }
}
