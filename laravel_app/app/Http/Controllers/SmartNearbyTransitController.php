<?php

namespace App\Http\Controllers;

use App\Services\PredictionService;
use App\Services\RouteAnalyticsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RuntimeException;

class SmartNearbyTransitController extends Controller
{
    public function index(): View
    {
        return view('smart-nearby-transit');
    }

    public function stops(): JsonResponse
    {
        $rows = DB::table('route_stops')
            ->join('route_metadata', 'route_metadata.id', '=', 'route_stops.route_metadata_id')
            ->whereNotNull('route_stops.latitude')
            ->whereNotNull('route_stops.longitude')
            ->where('route_stops.coordinate_status', 'source_reported_unverified')
            ->select([
                'route_stops.stop_id',
                'route_stops.stop_name',
                'route_stops.latitude',
                'route_stops.longitude',
                'route_stops.coordinate_status',
                'route_stops.coordinate_source',
                'route_stops.direction',
                'route_metadata.route_code',
                'route_metadata.transport_mode',
                'route_metadata.metadata_verified',
            ])
            ->distinct()
            ->orderBy('route_stops.stop_id')
            ->get();

        $stops = $rows->groupBy('stop_id')->map(function ($stopRows): array {
            $first = $stopRows->first();
            $routes = $stopRows->groupBy('route_code')->map(function ($routeRows, $routeCode): array {
                $verifiedModes = $routeRows
                    ->filter(fn ($row): bool => (bool) $row->metadata_verified && filled($row->transport_mode))
                    ->pluck('transport_mode')
                    ->unique()
                    ->values();

                return [
                    'code' => (string) $routeCode,
                    'directions' => $routeRows
                        ->pluck('direction')
                        ->map(static fn ($direction): string => (string) $direction)
                        ->filter(static fn (string $direction): bool => in_array($direction, ['0', '1'], true))
                        ->unique()
                        ->sort()
                        ->values(),
                    'transport_mode' => $verifiedModes->count() === 1
                        ? $verifiedModes->first()
                        : null,
                ];
            })->values();

            return [
                'id' => (string) $first->stop_id,
                'name' => (string) $first->stop_name,
                'latitude' => (float) $first->latitude,
                'longitude' => (float) $first->longitude,
                'coordinate_status' => (string) $first->coordinate_status,
                'coordinate_source' => (string) $first->coordinate_source,
                'routes' => $routes,
            ];
        })->values();

        return response()
            ->json([
                'data_source' => 'Koordinat halte dari data/raw/transjakarta.csv; belum diverifikasi secara independen terhadap GTFS.',
                'stops' => $stops,
            ])
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function demand(
        Request $request,
        PredictionService $predictions,
        RouteAnalyticsService $analytics
    ): JsonResponse {
        $validated = Validator::make($request->query(), [
            'route' => 'required|string|exists:route_metadata,route_code',
            'direction' => 'required|integer|in:0,1',
            'date' => 'required|date_format:Y-m-d',
            'hour' => 'required|integer|min:0|max:23',
        ])->validate();

        $route = (string) $validated['route'];
        $direction = (string) $validated['direction'];
        $hour = (int) $validated['hour'];
        $history = $analytics->routeHourlyContext($route, $direction, $hour);

        $catalogueAvailable = true;
        try {
            $modelRoutes = array_map('strval', $predictions->routes());
        } catch (ConnectionException) {
            $modelRoutes = [];
            $catalogueAvailable = false;
        }
        $catalogueAvailable = $catalogueAvailable && $modelRoutes !== [];
        $modelAvailableForRoute = in_array($route, $modelRoutes, true);
        $modelEstimate = null;
        $modelName = null;
        if ($modelAvailableForRoute) {
            $result = $predictions->predict([
                'route' => $route,
                'date' => $validated['date'],
                'hour' => $hour,
                'direction' => (int) $direction,
            ]);
            $prediction = $result['prediction']['predicted_passenger_demand'] ?? null;
            if (!is_numeric($prediction)) {
                throw new RuntimeException('Model mengembalikan estimasi permintaan rute dan jam yang tidak valid.');
            }
            $modelEstimate = (float) $prediction;
            $modelName = $result['model']['name'] ?? null;
        }

        $demandValue = $modelEstimate ?? $history['average'];
        $demandLevel = $demandValue !== null
            && $history['low_threshold'] !== null
            && $history['high_threshold'] !== null
                ? $analytics->classifyDemandValue(
                    (float) $demandValue,
                    $history['low_threshold'],
                    $history['high_threshold']
                )
                : null;

        return response()->json([
            'route' => $route,
            'direction' => (int) $direction,
            'date' => $validated['date'],
            'hour' => $hour,
            'demand' => [
                'value' => $demandValue,
                'unit' => 'transaksi tap-in tercatat/jam',
                'classification' => $demandLevel,
                'basis' => $modelEstimate !== null
                    ? 'Estimasi model FastAPI per rute dan jam'
                    : 'Rata-rata historis rute, arah, dan jam',
                'model_name' => $modelName,
                'model_status' => !$catalogueAvailable
                    ? 'unavailable'
                    : ($modelAvailableForRoute ? 'used' : 'route_not_supported'),
            ],
            'history' => [
                'average' => $history['average'],
                'observed_groups' => $history['groups'],
                'low_threshold' => $history['low_threshold'],
                'high_threshold' => $history['high_threshold'],
                'source_start_date' => $history['source_start_date'],
                'source_end_date' => $history['source_end_date'],
            ],
            'alternative' => [
                'hour' => $history['alternative']['hour'] ?? null,
                'average' => $history['alternative']['average'] ?? null,
                'is_lower' => $history['alternative_is_lower'],
            ],
            'data_source' => 'data/processed/transjakarta_hourly_observed.csv',
            'explanation' => $modelEstimate !== null
                ? 'Estimasi transaksi tap-in tercatat pada tingkat rute dan arah untuk tanggal dan jam yang dipilih. Model tidak memperkirakan aktivitas di tingkat halte maupun keterisian kendaraan.'
                : (!$catalogueAvailable
                    ? 'Katalog rute model tidak tersedia; yang ditampilkan hanya konteks historis rute dan jam.'
                    : 'Rute ini tidak tersedia pada model; yang ditampilkan hanya konteks historis rute dan jam.'),
        ]);
    }
}
