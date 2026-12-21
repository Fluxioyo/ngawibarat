<?php

namespace App\Http\Controllers;

use App\Services\RouteAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoricalDataController extends Controller
{
    public function index(Request $request, RouteAnalyticsService $analytics): View
    {
        $routeFilter = $request->string('route')->trim()->toString();
        $rows = $analytics->modelReadyRows(5000);
        if ($routeFilter !== '') {
            $rows = array_values(array_filter(
                $rows,
                fn ($row) => (string) $row['corridorID'] === $routeFilter
            ));
        }
        $routes = array_keys($analytics->observedAnalytics()['route_totals']);
        return view('historical', [
            'rows' => array_slice($rows, 0, 100),
            'routes' => $routes,
            'routeFilter' => $routeFilter,
        ]);
    }
}
