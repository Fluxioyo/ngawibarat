<?php

namespace Tests\Unit;

use App\Services\PredictionService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PredictionServiceTest extends TestCase
{
    public function test_prediction_request_sends_internal_service_token(): void
    {
        Http::fake([
            '*' => Http::response([
                'prediction' => ['predicted_passenger_demand' => 2.12],
                'model' => ['name' => 'Linear Regression'],
            ], 200),
        ]);

        putenv('AI_SERVICE_TOKEN=test-only-internal-token');

        (new PredictionService())->predict([
            'route' => '1',
            'date' => '2026-12-22',
            'hour' => 10,
            'direction' => 0,
        ]);

        Http::assertSent(function ($request): bool {
            return $request->hasHeader(
                'X-AI-Service-Token',
                'test-only-internal-token',
            );
        });
    }
}
