<?php

namespace App\Services;

class SpatialService
{
    private static ?array $geo = null;

    private static ?array $svgPaths = null;

    private static function rawGeo(): array
    {
        if (self::$geo === null) {
            $path = resource_path('data/kalbar-kabkota.json');
            self::$geo = json_decode((string) file_get_contents($path), true) ?: ['features' => []];
        }

        return self::$geo;
    }

    public static function svgPaths(): array
    {
        if (self::$svgPaths === null) {
            $path = resource_path('data/kalbar-svg-paths.json');
            self::$svgPaths = json_decode((string) file_get_contents($path), true) ?: [];
        }

        return self::$svgPaths;
    }

    public static function generateBaseKalbarGeoJSON(): array
    {
        $raw = self::rawGeo();
        $features = [];
        foreach ($raw['features'] ?? [] as $f) {
            $p = $f['properties'] ?? [];
            $features[] = [
                'type' => 'Feature',
                'id' => $p['code'] ?? null,
                'properties' => [
                    'region_code' => $p['code'] ?? null,
                    'region_name' => $p['name'] ?? null,
                    'region_type' => $p['type'] ?? null,
                    'capital_city' => $p['capitalCity'] ?? null,
                    'wgs84_longitude' => $p['wgs84Centroid'][0] ?? null,
                    'wgs84_latitude' => $p['wgs84Centroid'][1] ?? null,
                ],
                'geometry' => $f['geometry'] ?? null,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'crs' => ['type' => 'name', 'properties' => ['name' => 'urn:ogc:def:crs:OGC:1.3:CRS84']],
            'metadata' => [
                'title' => 'Batas Wilayah Spasial 14 Kabupaten/Kota Provinsi Kalimantan Barat',
                'source' => 'Satu Data Kalimantan Barat (BPS RI & Badan Informasi Geospasial / GADM)',
                'province' => 'Kalimantan Barat',
                'total_regions' => count($features),
                'exported_at' => now()->toIso8601String(),
            ],
            'features' => $features,
        ];
    }

    public static function generateDatasetGeoJSON(array $dataset, array $records, ?int $targetYear = null): array
    {
        $years = array_values(array_unique(array_map(fn ($r) => (int) $r['year'], $records)));
        rsort($years);
        $selectedYear = ($targetYear && in_array($targetYear, $years, true)) ? $targetYear : ($years[0] ?? 2024);

        $recordMap = [];
        foreach ($records as $r) {
            if ((int) $r['year'] === $selectedYear) {
                $recordMap[$r['region_code']] = $r;
            }
        }

        $raw = self::rawGeo();
        $features = [];
        foreach ($raw['features'] ?? [] as $f) {
            $p = $f['properties'] ?? [];
            $code = $p['code'] ?? '';
            $rec = $recordMap[$code] ?? null;
            $val = $rec ? (float) $rec['value'] : null;
            $features[] = [
                'type' => 'Feature',
                'id' => $code,
                'properties' => [
                    'region_code' => $code,
                    'region_name' => $p['name'] ?? null,
                    'region_type' => $p['type'] ?? null,
                    'capital_city' => $p['capitalCity'] ?? null,
                    'wgs84_longitude' => $p['wgs84Centroid'][0] ?? null,
                    'wgs84_latitude' => $p['wgs84Centroid'][1] ?? null,
                    'dataset_slug' => $dataset['slug'],
                    'dataset_title' => $dataset['title'],
                    'year' => $selectedYear,
                    'value' => $val,
                    'unit' => $dataset['unit'],
                    'status' => $rec['status'] ?? 'final',
                    'polarity' => $dataset['polarity'],
                    'formatted_value' => $val !== null ? $val.' '.$dataset['unit'] : '-',
                ],
                'geometry' => $f['geometry'] ?? null,
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'crs' => ['type' => 'name', 'properties' => ['name' => 'urn:ogc:def:crs:OGC:1.3:CRS84']],
            'metadata' => [
                'title' => $dataset['title'].' - Spasial Kalimantan Barat ('.$selectedYear.')',
                'source' => 'Satu Data Kalimantan Barat - '.($dataset['organization']['name'] ?? ''),
                'province' => 'Kalimantan Barat',
                'total_regions' => count($features),
                'year' => $selectedYear,
                'unit' => $dataset['unit'],
                'exported_at' => now()->toIso8601String(),
            ],
            'features' => $features,
        ];
    }
}
