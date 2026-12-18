<?php

namespace App\Services;

class CkanTransformer
{
    private static function toIso(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->toIso8601ZuluString();
        } catch (\Throwable) {
            return null;
        }
    }

    private static function buildStatisticalResources(array $dataset, string $baseUrl, string $created): array
    {
        return [
            [
                'id' => $dataset['id'].'-csv',
                'package_id' => $dataset['id'],
                'name' => $dataset['title'].' (CSV Tidy Data)',
                'description' => 'Format baris deret waktu berstandar Tidy Data untuk '.$dataset['title'],
                'format' => 'CSV',
                'url' => $baseUrl.'/api/v1/datasets/'.$dataset['slug'].'/export?format=csv',
                'mimetype' => 'text/csv',
                'created' => $created,
                'state' => 'active',
            ],
            [
                'id' => $dataset['id'].'-xlsx',
                'package_id' => $dataset['id'],
                'name' => $dataset['title'].' (Excel .xlsx Multi-Sheet)',
                'description' => 'Format lembar kerja Microsoft Excel multi-sheet dilengkapi sheet Metadata SDI',
                'format' => 'XLSX',
                'url' => $baseUrl.'/api/v1/datasets/'.$dataset['slug'].'/export?format=xlsx',
                'mimetype' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'created' => $created,
                'state' => 'active',
            ],
            [
                'id' => $dataset['id'].'-json',
                'package_id' => $dataset['id'],
                'name' => $dataset['title'].' (RESTful API v1 JSON)',
                'description' => 'Endpoint API publik format JSON untuk konsumsi sistem portal Satu Data Indonesia',
                'format' => 'JSON',
                'url' => $baseUrl.'/api/v1/datasets/'.$dataset['slug'],
                'mimetype' => 'application/json',
                'created' => $created,
                'state' => 'active',
            ],
        ];
    }

    private static function buildDocumentResources(array $dataset, string $created): array
    {
        $resources = [];
        foreach (($dataset['resources'] ?? []) as $index => $resource) {
            if (empty($resource['file_url'])) {
                continue;
            }
            $resources[] = [
                'id' => $resource['id'] ?? ($dataset['id'].'-doc-'.$index),
                'package_id' => $dataset['id'],
                'name' => $resource['title'] ?? ($dataset['title'].' ('.strtoupper($resource['format'] ?? 'Dokumen').')'),
                'description' => $resource['description'] ?? ('Dokumen sumber untuk '.$dataset['title']),
                'format' => strtoupper($resource['format'] ?? 'PDF'),
                'url' => $resource['file_url'],
                'mimetype' => $resource['mime_type'] ?? '',
                'created' => self::toIso($resource['created_at'] ?? null) ?? $created,
                'state' => 'active',
            ];
        }

        return $resources;
    }

    private static function computeCoverage(array $dataset): array
    {
        $records = $dataset['records'] ?? [];
        $recordCount = count($records);
        if ($recordCount > 0) {
            $years = array_map(fn ($r) => (int) $r['year'], $records);
            $minYear = min($years);
            $maxYear = max($years);
            $temporal = $minYear === $maxYear ? (string) $minYear : $minYear.'-'.$maxYear;
            $regionCount = count(array_unique(array_map(fn ($r) => $r['region_code'], $records)));
            $spatial = $regionCount === 1 ? '1 wilayah' : $regionCount.' wilayah';

            return ['temporal' => $temporal, 'spatial' => $spatial, 'recordCount' => $recordCount];
        }

        $summaryCount = (int) ($dataset['records_count'] ?? 0);
        if ($summaryCount === 0) {
            return ['temporal' => '', 'spatial' => '', 'recordCount' => 0];
        }
        $years = array_map('intval', $dataset['coverage_years'] ?? []);
        $temporal = '';
        if (count($years) > 0) {
            $minYear = min($years);
            $maxYear = max($years);
            $temporal = $minYear === $maxYear ? (string) $minYear : $minYear.'-'.$maxYear;
        }
        $regionCount = (int) ($dataset['region_count'] ?? 0);
        $spatial = $regionCount === 0 ? '' : ($regionCount === 1 ? '1 wilayah' : $regionCount.' wilayah');

        return ['temporal' => $temporal, 'spatial' => $spatial, 'recordCount' => $summaryCount];
    }

    public static function transformToCKANPackage(array $dataset, ?string $baseUrl = null): array
    {
        $baseUrl ??= (string) config('portal.ckanBaseUrl');
        $created = self::toIso($dataset['created_at'] ?? null) ?? self::toIso($dataset['updated_at'] ?? null) ?? now()->toIso8601ZuluString();
        $modified = self::toIso($dataset['updated_at'] ?? null) ?? $created;
        ['temporal' => $temporal, 'spatial' => $spatial, 'recordCount' => $recordCount] = self::computeCoverage($dataset);
        $isMetadataOnly = $recordCount === 0;
        $dataStatus = $isMetadataOnly ? 'metadata_only' : DatasetService::dataStatus($dataset);
        $nature = $dataset['nature'] ?? ($isMetadataOnly ? 'METADATA_ONLY' : 'STATISTICAL_TIMESERIES');
        $resources = $isMetadataOnly ? self::buildDocumentResources($dataset, $created) : self::buildStatisticalResources($dataset, $baseUrl, $created);
        $sdi = $dataset['metadataSDI'] ?? [];
        $org = $dataset['organization'] ?? ['id' => '', 'name' => '-', 'slug' => '-'];
        $topic = $dataset['topic'] ?? ['id' => '', 'name' => '-', 'slug' => '-', 'description' => ''];

        $extras = [
            ['key' => 'sdi_concept', 'value' => $sdi['concept'] ?? ''],
            ['key' => 'sdi_definition', 'value' => $sdi['definition'] ?? ''],
            ['key' => 'sdi_interpretation', 'value' => $sdi['interpretation'] ?? ''],
            ['key' => 'sdi_calculation_method', 'value' => $sdi['calculation_method'] ?? ''],
            ['key' => 'sdi_measure', 'value' => $sdi['measure'] ?? $dataset['unit']],
            ['key' => 'sdi_update_frequency', 'value' => $sdi['update_frequency'] ?? $dataset['frequency']],
            ['key' => 'sdi_access_level', 'value' => $sdi['access_level'] ?? 'Publik'],
            ['key' => 'polarity', 'value' => $dataset['polarity']],
            ['key' => 'aggregation_method', 'value' => $dataset['aggregation_method'] ?? 'none'],
            ['key' => 'data_status', 'value' => $dataStatus],
            ['key' => 'nature', 'value' => $nature],
            ['key' => 'record_count', 'value' => (string) $recordCount],
            ['key' => 'spatial_coverage', 'value' => $spatial],
            ['key' => 'time_coverage', 'value' => $temporal],
        ];

        return [
            'id' => $dataset['id'],
            'name' => $dataset['slug'],
            'title' => $dataset['title'],
            'notes' => $dataset['description'],
            'license_id' => 'cc-by',
            'license_title' => 'Creative Commons Attribution',
            'owner_org' => $org['id'] ?? '',
            'maintainer' => $org['name'] ?? '',
            'maintainer_email' => $org['contact_email'] ?? 'diskominfo@kalbarprov.go.id',
            'metadata_created' => $created,
            'metadata_modified' => $modified,
            'organization' => [
                'id' => $org['id'] ?? '',
                'name' => $org['slug'] ?? '',
                'title' => $org['name'] ?? '',
                'description' => $org['name'] ?? '',
                'image_url' => $org['logo_url'] ?? '',
                'created' => $created,
                'state' => 'active',
            ],
            'groups' => [[
                'id' => $topic['id'] ?? '',
                'name' => $topic['slug'] ?? '',
                'title' => $topic['name'] ?? '',
                'description' => $topic['description'] ?? '',
            ]],
            'resources' => $resources,
            'extras' => $extras,
            'num_resources' => count($resources),
            'state' => 'active',
            'data_status' => $dataStatus,
            'nature' => $nature,
            'record_count' => $recordCount,
        ];
    }
}
