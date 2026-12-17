<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;

class AnalyticsController extends Controller
{
    public function index()
    {
        $summary = AnalyticsService::getAnalyticsHubSummary();

        return view('analytics.index', ['summary' => $summary]);
    }

    public function show(string $story)
    {
        $payload = AnalyticsService::getStoryPayload($story);
        if (! $payload) {
            abort(404);
        }

        return view('analytics.show', [
            'payload' => $payload,
            'svgPaths' => \App\Services\SpatialService::svgPaths(),
        ]);
    }
}
