<?php

namespace App\Http\Controllers;

use App\Services\JourneyPlannerService;
use App\Services\RouteAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JourneyPlannerController extends Controller
{
    public function index(
        Request $request,
        JourneyPlannerService $planner,
        RouteAnalyticsService $analytics
    ): View {
        $data = $request->validate([
            'origin' => ['nullable', 'required_with:destination', 'string', 'in:harapan_indah,pulo_gadung'],
            'destination' => ['nullable', 'required_with:origin', 'string', 'different:origin', 'in:harapan_indah,pulo_gadung'],
            'departure_date' => ['nullable', 'date_format:Y-m-d'],
            'departure_hour' => ['nullable', 'integer', 'between:0,23'],
        ]);

        $journey = null;
        $demandContext = null;
        if (isset($data['origin'], $data['destination'])) {
            $journey = $planner->demoPlan($data['origin'], $data['destination']);
            $demandContext = $analytics->hourlyDemandContext(
                (int) ($data['departure_hour'] ?? 7)
            );
        }

        return view('journey-planner', [
            'locations' => $planner->locations(),
            'journey' => $journey,
            'demandContext' => $demandContext,
            'departureDate' => $data['departure_date'] ?? now()->toDateString(),
            'departureHour' => (int) ($data['departure_hour'] ?? 7),
            'selectedOrigin' => $data['origin'] ?? '',
            'selectedDestination' => $data['destination'] ?? '',
        ]);
    }
}
