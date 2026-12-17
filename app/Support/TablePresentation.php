<?php

namespace App\Support;

/**
 * Konfigurasi presentasi Tabel Statistik gaya BPS untuk setiap dataset.
 * Disimpan di `datasets.presentation_config` (JSONB), dengan smart defaults
 * untuk 567 dataset existing yang belum memiliki konfigurasi eksplisit.
 */
class TablePresentation
{
    public const LAYOUTS = ['region_by_year', 'region_by_category', 'category_by_year'];

    public const DEFAULT_TABS = ['table', 'chart', 'map', 'ranking', 'compare'];

    public const PROVINCE_POSITIONS = ['bottom', 'top', 'hidden'];

    public const ROW_SORTS = ['bps_code', 'name_asc', 'latest_desc', 'latest_asc'];

    public static function defaultsFor(array $dataset): array
    {
        $provinceCode = (string) config('portal.provinceCode', '6100');
        $records = $dataset['records'] ?? [];
        $hasCategories = ! empty($dataset['has_categories']) && count($dataset['categories'] ?? []) > 0;

        $hasSpatial = false;
        if (array_key_exists('has_spatial', $dataset)) {
            $hasSpatial = (bool) $dataset['has_spatial'];
        } else {
            foreach ($records as $r) {
                if (($r['region_code'] ?? null) !== $provinceCode) {
                    $hasSpatial = true;
                    break;
                }
            }
        }

        $layout = (! $hasSpatial && $hasCategories) ? 'category_by_year' : 'region_by_year';

        return [
            'layout' => $layout,
            'default_tab' => 'table',
            'province_position' => 'bottom',
            'row_sort' => 'bps_code',
            'decimals' => 2,
            'footnote' => '',
            'show_chart' => true,
            'show_map' => $hasSpatial,
            'show_ranking' => $hasSpatial,
            'show_compare' => $hasSpatial,
            'show_narrative' => true,
        ];
    }

    public static function resolve(array $dataset): array
    {
        $defaults = self::defaultsFor($dataset);
        $raw = $dataset['presentation_config'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $raw = json_decode($raw, true);
        }
        if (! is_array($raw)) {
            return $defaults;
        }

        return self::sanitize($raw, $defaults);
    }

    public static function sanitize(array $input, ?array $fallback = null): array
    {
        $base = $fallback ?? [
            'layout' => 'region_by_year',
            'default_tab' => 'table',
            'province_position' => 'bottom',
            'row_sort' => 'bps_code',
            'decimals' => 2,
            'footnote' => '',
            'show_chart' => true,
            'show_map' => true,
            'show_ranking' => true,
            'show_compare' => true,
            'show_narrative' => true,
        ];

        $layout = in_array($input['layout'] ?? null, self::LAYOUTS, true) ? $input['layout'] : $base['layout'];
        $defaultTab = in_array($input['default_tab'] ?? null, self::DEFAULT_TABS, true) ? $input['default_tab'] : $base['default_tab'];
        $provincePos = in_array($input['province_position'] ?? null, self::PROVINCE_POSITIONS, true) ? $input['province_position'] : $base['province_position'];
        $rowSort = in_array($input['row_sort'] ?? null, self::ROW_SORTS, true) ? $input['row_sort'] : $base['row_sort'];
        $decimals = isset($input['decimals']) && is_numeric($input['decimals'])
            ? max(0, min(4, (int) $input['decimals']))
            : $base['decimals'];
        $footnote = is_string($input['footnote'] ?? null)
            ? mb_substr(trim($input['footnote']), 0, 500)
            : (string) $base['footnote'];

        return [
            'layout' => $layout,
            'default_tab' => $defaultTab,
            'province_position' => $provincePos,
            'row_sort' => $rowSort,
            'decimals' => $decimals,
            'footnote' => $footnote,
            'show_chart' => array_key_exists('show_chart', $input) ? (bool) $input['show_chart'] : (bool) $base['show_chart'],
            'show_map' => array_key_exists('show_map', $input) ? (bool) $input['show_map'] : (bool) $base['show_map'],
            'show_ranking' => array_key_exists('show_ranking', $input) ? (bool) $input['show_ranking'] : (bool) $base['show_ranking'],
            'show_compare' => array_key_exists('show_compare', $input) ? (bool) $input['show_compare'] : (bool) $base['show_compare'],
            'show_narrative' => array_key_exists('show_narrative', $input) ? (bool) $input['show_narrative'] : (bool) $base['show_narrative'],
        ];
    }
}
