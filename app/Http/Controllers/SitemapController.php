<?php

namespace App\Http\Controllers;

use App\Services\DatasetService;
use App\Support\AnalyticsRegistry;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Port dari src/app/sitemap.ts (Phase 33 & 52).
 */
class SitemapController extends Controller
{
    public function index(Request $request)
    {
        $baseUrl = rtrim((string) (config('app.url') ?: $request->getSchemeAndHttpHost()), '/');
        $datasets = DatasetService::getDatasetsForCatalog();

        $urls = [
            ['loc' => $baseUrl.'/', 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => null],
            ['loc' => $baseUrl.'/dataset', 'changefreq' => 'daily', 'priority' => '0.9', 'lastmod' => null],
            ['loc' => $baseUrl.'/analisis', 'changefreq' => 'weekly', 'priority' => '0.8', 'lastmod' => null],
            ['loc' => $baseUrl.'/jadwal-rilis', 'changefreq' => 'weekly', 'priority' => '0.6', 'lastmod' => null],
        ];

        foreach (AnalyticsRegistry::all() as $story) {
            $urls[] = [
                'loc' => $baseUrl.'/analisis/'.$story['id'],
                'changefreq' => 'weekly',
                'priority' => '0.7',
                'lastmod' => null,
            ];
        }

        foreach ($datasets as $d) {
            $lastmod = null;
            if (! empty($d['updated_at'])) {
                try {
                    $lastmod = Carbon::parse($d['updated_at'])->toAtomString();
                } catch (\Throwable) {
                    $lastmod = null;
                }
            }
            $urls[] = [
                'loc' => $baseUrl.'/dataset/'.$d['slug'],
                'changefreq' => 'weekly',
                'priority' => ($d['data_status'] ?? null) === 'verified' ? '0.8' : '0.5',
                'lastmod' => $lastmod,
            ];
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $entry = '  <url><loc>'.htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            if ($u['lastmod']) {
                $entry .= '<lastmod>'.$u['lastmod'].'</lastmod>';
            }
            $entry .= '<changefreq>'.$u['changefreq'].'</changefreq>';
            $entry .= '<priority>'.$u['priority'].'</priority></url>';
            $xml[] = $entry;
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600, s-maxage=3600',
        ]);
    }
}
