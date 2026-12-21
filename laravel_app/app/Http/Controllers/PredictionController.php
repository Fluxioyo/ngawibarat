<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function create(PredictionService $service): View
    {
        return view('prediction', [
            'routes' => $service->routes(),
            'modelInfo' => $service->modelInfo(),
        ]);
    }

    public function store(Request $request, PredictionService $service)
    {
        $validated = Validator::make($request->all(), [
            'route' => 'required|string',
            'prediction_date' => 'required|date',
            'hour' => 'required|integer|min:0|max:23',
            'direction' => 'required|integer|in:0,1',
            'lag_1' => 'nullable|numeric|min:0',
            'lag_24' => 'nullable|numeric|min:0',
            'rolling_3' => 'nullable|numeric|min:0',
        ]);

        if ($validated->fails()) {
            return back()->withErrors($validated)->withInput();
        }

        $data = $validated->validated();
        try {
            $result = $service->predict([
                'route' => $data['route'],
                'date' => $data['prediction_date'],
                'hour' => (int) $data['hour'],
                'direction' => (int) $data['direction'],
                'lag_1' => $data['lag_1'] ?? null,
                'lag_24' => $data['lag_24'] ?? null,
                'rolling_3' => $data['rolling_3'] ?? null,
            ]);
        } catch (\Throwable $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $prediction = (float) $result['prediction']['predicted_passenger_demand'];
        $modelName = (string) ($result['model']['name'] ?? 'Unknown');
        Prediction::create([
            'route' => $data['route'],
            'direction' => (int) $data['direction'],
            'prediction_date' => $data['prediction_date'],
            'hour' => (int) $data['hour'],
            'predicted_passenger_demand' => $prediction,
            'model_name' => $modelName,
            'lag_1' => $data['lag_1'] ?? null,
            'lag_24' => $data['lag_24'] ?? null,
            'rolling_3' => $data['rolling_3'] ?? null,
        ]);

        return back()->with([
            'prediction_result' => $prediction,
            'prediction_model' => $modelName,
            'prediction_route' => $data['route'],
        ]);
    }
}
