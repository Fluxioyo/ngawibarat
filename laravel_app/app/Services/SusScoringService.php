<?php

namespace App\Services;

class SusScoringService
{
    public function score(array $answers): float
    {
        $total = 0;
        foreach ($answers as $question => $response) {
            $number = (int) $question;
            $total += $number % 2 === 1
                ? ((int) $response - 1)
                : (5 - (int) $response);
        }
        return $total * 2.5;
    }
}
