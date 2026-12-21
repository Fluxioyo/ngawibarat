<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Models\RouteMetadata;
use App\Services\RouteAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(RouteAnalyticsService $analytics): View
    {
        $historical = $analytics->observedAnalytics();
        $routeMetadata = RouteMetadata::query()
            ->whereIn('route_code', array_keys($historical['route_totals']))
            ->get()
            ->keyBy('route_code');
        $topRoutes = collect($historical['route_totals'])
            ->take(10)
            ->map(fn (float $total, string $code): array => [
                'code' => $code,
                'name' => $routeMetadata->get($code)?->route_name,
                'total' => $total,
            ])
            ->values();
        $observedHours = array_filter(
            $historical['hourly_averages'],
            static fn (?float $average): bool => $average !== null
        );
        $peakHour = $observedHours === []
            ? null
            : array_search(max($observedHours), $historical['hourly_averages'], true);
        $lowHour = $observedHours === []
            ? null
            : array_search(min($observedHours), $historical['hourly_averages'], true);

        return view('dashboard', [
            'routeCount' => $analytics->modelReadyCount(),
            'totalRoutes' => count($historical['route_totals']),
            'historical' => $historical,
            'topRoutes' => $topRoutes,
            'peakHour' => $peakHour,
            'lowHour' => $lowHour,
            'latestPredictions' => Prediction::latest()->take(5)->get(),
        ]);
    }
}
