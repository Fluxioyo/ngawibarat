<?php

namespace App\Http\Controllers;

use App\Models\RouteMetadata;
use App\Services\RouteAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouteAnalyticsController extends Controller
{
    public function index(Request $request, RouteAnalyticsService $analytics): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'route' => ['nullable', 'string', 'exists:route_metadata,route_code'],
            'mode' => ['nullable', 'string', 'exists:route_metadata,transport_mode'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $source = $analytics->observedAnalytics();
        $from = $filters['from'] ?? $source['source_start_date'];
        $to = $filters['to'] ?? $source['source_end_date'];
        $selectedMode = $filters['mode'] ?? null;
        $modeRouteCodes = $selectedMode === null
            ? null
            : RouteMetadata::query()
                ->where('transport_mode', $selectedMode)
                ->pluck('route_code')
                ->all();
        $historical = $analytics->observedAnalytics(
            $filters['route'] ?? null,
            $from,
            $to,
            $modeRouteCodes
        );

        $routesQuery = RouteMetadata::query()->orderBy('route_code');
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $routesQuery->where(function ($query) use ($search): void {
                $query->where('route_code', 'like', "%{$search}%")
                    ->orWhere('route_name', 'like', "%{$search}%");
            });
        }
        if ($selectedMode !== null) {
            $routesQuery->where('transport_mode', $selectedMode);
        }
        $routeDirectory = $routesQuery->paginate(30)->withQueryString();
        $routeDirectory->getCollection()->transform(function (RouteMetadata $item) use ($historical) {
            $item->setAttribute(
                'historical_transactions',
                $historical['route_totals'][$item->route_code] ?? 0
            );
            $item->setAttribute(
                'observed_records',
                $historical['route_observation_counts'][$item->route_code] ?? 0
            );

            return $item;
        });

        $selectedRoute = isset($filters['route'])
            ? RouteMetadata::query()->where('route_code', $filters['route'])->first()
            : null;
        $selectedStops = $selectedRoute?->stops()
            ->orderByDesc('observation_count')
            ->orderBy('stop_name')
            ->limit(12)
            ->get() ?? collect();
        $topRouteCodes = array_slice(array_keys($historical['route_totals']), 0, 10);
        $routeNames = RouteMetadata::query()
            ->whereIn('route_code', $topRouteCodes)
            ->pluck('route_name', 'route_code');
        $topRoutes = collect($historical['route_totals'])
            ->take(10)
            ->map(fn (float $total, string $code): array => [
                'code' => $code,
                'name' => $routeNames->get($code),
                'total' => $total,
            ])
            ->values();
        $supportedModes = RouteMetadata::query()
            ->whereNotNull('transport_mode')
            ->distinct()
            ->orderBy('transport_mode')
            ->pluck('transport_mode');

        return view('routes', [
            'filters' => [
                'search' => $filters['search'] ?? '',
                'route' => $filters['route'] ?? '',
                'mode' => $selectedMode ?? '',
                'from' => $from,
                'to' => $to,
            ],
            'historical' => $historical,
            'routeDirectory' => $routeDirectory,
            'selectedRoute' => $selectedRoute,
            'selectedStops' => $selectedStops,
            'topRoutes' => $topRoutes,
            'routeCount' => RouteMetadata::query()->count(),
            'supportedModes' => $supportedModes,
            'modesAvailable' => $supportedModes->isNotEmpty(),
        ]);
    }
}
