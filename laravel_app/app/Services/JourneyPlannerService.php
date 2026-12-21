<?php

namespace App\Services;

use InvalidArgumentException;

class JourneyPlannerService
{
    public function locations(): array
    {
        return [
            'harapan_indah' => 'Harapan Indah, Bekasi',
            'pulo_gadung' => 'Pulo Gadung, Jakarta',
        ];
    }

    public function demoPlan(string $origin, string $destination): array
    {
        if (
            !array_key_exists($origin, $this->locations())
            || !array_key_exists($destination, $this->locations())
            || $origin === $destination
        ) {
            throw new InvalidArgumentException('Choose two different demo locations.');
        }

        $locations = $this->locations();

        return [
            'origin' => $locations[$origin],
            'destination' => $locations[$destination],
            'duration_minutes' => 55,
            'transfer_count' => 1,
            'steps' => [
                [
                    'name' => 'Simulated boarding point near '.$locations[$origin],
                    'kind' => 'Demo boarding point',
                ],
                [
                    'name' => 'Simulated transfer point',
                    'kind' => 'Demo transfer',
                ],
                [
                    'name' => 'Simulated drop-off point near '.$locations[$destination],
                    'kind' => 'Demo drop-off point',
                ],
            ],
        ];
    }
}
