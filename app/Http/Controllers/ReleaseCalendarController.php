<?php

namespace App\Http\Controllers;

use App\Services\ReleaseCalendarService;

class ReleaseCalendarController extends Controller
{
    private const MONTH_NAMES = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function index()
    {
        $firstPage = ReleaseCalendarService::getReleasePage(null, 1, 24);
        $stats = ReleaseCalendarService::getReleaseCalendarStats();
        $producers = ReleaseCalendarService::getProducersList();
        $periodicities = ReleaseCalendarService::getPeriodicityList();
        $currentMonth = now()->month;
        $currentMonthName = self::MONTH_NAMES[$currentMonth - 1];

        return view('release-calendar', [
            'firstPage' => $firstPage,
            'stats' => $stats,
            'producers' => $producers,
            'periodicities' => $periodicities,
            'currentMonth' => $currentMonth,
            'currentMonthName' => $currentMonthName,
            'monthNames' => self::MONTH_NAMES,
        ]);
    }
}
