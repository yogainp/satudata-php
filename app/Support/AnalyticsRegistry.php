<?php

namespace App\Support;

/**
 * Port dari src/modules/registry/analytics-registry.ts (Phase 52 §3.1).
 */
class AnalyticsRegistry
{
    private const PERKEBUNAN = [
        'produksi-kelapa-sawit',
        'produksi-karet',
        'produksi-kopi',
        'produksi-kakao',
        'produksi-lada',
        'produksi-kelapa-dalam',
    ];

    private const SDM_KESEHATAN = [
        'tenaga-keperawatan',
        'tenaga-kebidanan',
        'puskesmas',
        'fasyankes',
    ];

    private const PENDIDIKAN = ['jumlah-sekolah', 'jumlah-siswa'];

    public static function all(): array
    {
        return [
            [
                'id' => 'panel-perkebunan',
                'title' => 'Panel Perkebunan Kalbar',
                'description' => 'Tren produksi provinsi, peringkat kab/kota, dan konsentrasi produksi enam komoditas perkebunan utama Kalimantan Barat.',
                'indicatorSlugs' => self::PERKEBUNAN,
                'sections' => [
                    [
                        'kind' => 'trend-multi',
                        'title' => 'Tren produksi provinsi (enam komoditas)',
                        'note' => 'Deret tahunan dari data_records — tahun tanpa data dibiarkan kosong.',
                        'indicators' => self::PERKEBUNAN,
                    ],
                    ['kind' => 'ranking-per-indicator', 'title' => 'Peringkat produksi per kabupaten/kota', 'indicators' => self::PERKEBUNAN],
                    ['kind' => 'share-table', 'title' => 'Konsentrasi produksi per kabupaten/kota', 'indicators' => self::PERKEBUNAN],
                ],
            ],
            [
                'id' => 'disparitas-antar-wilayah',
                'title' => 'Disparitas Antar Kabupaten/Kota',
                'description' => 'Peta tematik, perbandingan dua wilayah, dan disparitas tertinggi-vs-terendah untuk seluruh indikator tier A/B yang punya record level kab/kota — dipilih runtime dari snapshot kualitas.',
                'indicatorSlugs' => [],
                'sections' => [
                    ['kind' => 'choropleth', 'title' => 'Peta tematik per indikator', 'indicators' => []],
                    ['kind' => 'head-to-head', 'title' => 'Head-to-head dua wilayah', 'indicators' => []],
                    ['kind' => 'ranking-per-indicator', 'title' => 'Peringkat capaian daerah', 'indicators' => []],
                ],
            ],
            [
                'id' => 'sdm-kesehatan',
                'title' => 'SDM Kesehatan',
                'description' => 'Distribusi tenaga keperawatan, kebidanan, dan fasilitas kesehatan tingkat provinsi serta peringkat kab/kota.',
                'indicatorSlugs' => self::SDM_KESEHATAN,
                'sections' => [
                    ['kind' => 'trend-per-indicator', 'title' => 'Tren per profesi/fasilitas', 'indicators' => self::SDM_KESEHATAN],
                    ['kind' => 'ranking-per-indicator', 'title' => 'Peringkat kab/kota per indikator', 'indicators' => self::SDM_KESEHATAN],
                ],
            ],
            [
                'id' => 'infrastruktur-pendidikan',
                'title' => 'Infrastruktur Pendidikan',
                'description' => 'Tren jumlah sekolah dan siswa Kalimantan Barat beserta sebarannya per kabupaten/kota.',
                'indicatorSlugs' => self::PENDIDIKAN,
                'sections' => [
                    ['kind' => 'trend-per-indicator', 'title' => 'Tren per indikator', 'indicators' => self::PENDIDIKAN],
                    ['kind' => 'ranking-per-indicator', 'title' => 'Peringkat kab/kota per indikator', 'indicators' => self::PENDIDIKAN],
                ],
            ],
            [
                'id' => 'ntp-provinsi',
                'title' => 'Nilai Tukar Petani (NTP) Provinsi',
                'description' => 'Deret tahunan NTP Kalimantan Barat dengan perubahan YoY polarity-aware — naik NTP berarti daya tukar petani membaik.',
                'indicatorSlugs' => ['ntp'],
                'sections' => [
                    ['kind' => 'trend-per-indicator', 'title' => 'Tren NTP provinsi', 'indicators' => ['ntp']],
                    ['kind' => 'yoy-table', 'title' => 'Perubahan tahunan (YoY)', 'indicators' => ['ntp']],
                ],
            ],
        ];
    }

    public static function get(string $id): ?array
    {
        foreach (self::all() as $def) {
            if ($def['id'] === $id) {
                return $def;
            }
        }

        return null;
    }
}
