<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PredictionService
{
    public function predict(array $payload): array
    {
        $baseUrl = rtrim(env('AI_SERVICE_URL', 'http://127.0.0.1:8000'), '/');

        try {
            $response = Http::timeout((int) env('AI_SERVICE_TIMEOUT', 10))
                ->acceptJson()
                ->withHeaders([
                    'X-AI-Service-Token' => (string) env('AI_SERVICE_TOKEN', ''),
                ])
                ->post($baseUrl . '/predict', $payload);
        } catch (\Throwable $exception) {
            throw new RuntimeException('AI service is unavailable.');
        }

        if (!$response->successful()) {
            $message = $response->json('detail') ?: 'The prediction request was rejected.';
            throw new RuntimeException(is_string($message) ? $message : 'Invalid prediction request.');
        }

        return $response->json();
    }

    public function routes(): array
    {
        $baseUrl = rtrim(env('AI_SERVICE_URL', 'http://127.0.0.1:8000'), '/');
        $response = Http::timeout(10)
            ->withHeaders([
                'X-AI-Service-Token' => (string) env('AI_SERVICE_TOKEN', ''),
            ])
            ->get($baseUrl . '/routes');
        if (!$response->successful()) {
            return [];
        }
        return $response->json('routes', []);
    }

    public function modelInfo(): array
    {
        $baseUrl = rtrim(env('AI_SERVICE_URL', 'http://127.0.0.1:8000'), '/');
        $response = Http::timeout(10)
            ->withHeaders([
                'X-AI-Service-Token' => (string) env('AI_SERVICE_TOKEN', ''),
            ])
            ->get($baseUrl . '/model-info');
        return $response->successful() ? $response->json() : [];
    }
}
