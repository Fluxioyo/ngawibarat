<?php

namespace App\Services;

use RuntimeException;

class RouteAnalyticsService
{
    public function modelReadyRows(int $limit = 1000): array
    {
        $handle = $this->openCsv('../data/processed/transjakarta_model_ready.csv');
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException('The model-ready dataset is empty.');
        }

        $rows = [];
        while (($data = fgetcsv($handle)) !== false && count($rows) < $limit) {
            $row = array_combine($headers, $data);
            if ($row === false) {
                fclose($handle);
                throw new RuntimeException('A model-ready CSV row does not match its header.');
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    public function modelReadyCount(): int
    {
        $handle = $this->openCsv('../data/processed/transjakarta_model_ready.csv');
        if (fgetcsv($handle) === false) {
            fclose($handle);
            throw new RuntimeException('The model-ready dataset is empty.');
        }

        $count = 0;
        while (fgetcsv($handle) !== false) {
            $count++;
        }
        fclose($handle);

        return $count;
    }

    public function observedAnalytics(
        ?string $route = null,
        ?string $from = null,
        ?string $to = null,
        ?array $allowedRoutes = null,
        ?string $direction = null
    ): array {
        $handle = $this->openCsv('../data/processed/transjakarta_hourly_observed.csv');
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException('The observed hourly dataset is empty.');
        }

        $routeTotals = [];
        $routeObservationCounts = [];
        $hourlyTotals = array_fill(0, 24, 0);
        $hourlyGroups = array_fill(0, 24, 0);
        $sourceStart = null;
        $sourceEnd = null;
        $filteredStart = null;
        $filteredEnd = null;
        $selectedStart = null;
        $selectedEnd = null;
        $overallTransactions = 0;
        $overallGroups = 0;
        $overallDates = [];
        $selectedTransactions = 0;
        $selectedGroups = 0;
        $selectedDates = [];

        while (($values = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $values);
            if ($row === false) {
                fclose($handle);
                throw new RuntimeException('An observed hourly CSV row does not match its header.');
            }

            $date = (string) $row['date'];
            $sourceStart = $sourceStart === null ? $date : min($sourceStart, $date);
            $sourceEnd = $sourceEnd === null ? $date : max($sourceEnd, $date);

            if (($from !== null && $date < $from) || ($to !== null && $date > $to)) {
                continue;
            }

            $routeCode = (string) $row['corridorID'];
            if ($allowedRoutes !== null && !in_array($routeCode, $allowedRoutes, true)) {
                continue;
            }

            $hour = filter_var($row['hour'], FILTER_VALIDATE_INT);
            $count = filter_var($row['passenger_count'], FILTER_VALIDATE_FLOAT);
            if ($hour === false || $hour < 0 || $hour > 23 || $count === false) {
                fclose($handle);
                throw new RuntimeException('An observed hourly CSV row contains invalid demand data.');
            }

            $overallTransactions += $count;
            $overallGroups++;
            $overallDates[$date] = true;
            $routeTotals[$routeCode] = ($routeTotals[$routeCode] ?? 0) + $count;
            $routeObservationCounts[$routeCode] = ($routeObservationCounts[$routeCode] ?? 0) + 1;
            $filteredStart = $filteredStart === null ? $date : min($filteredStart, $date);
            $filteredEnd = $filteredEnd === null ? $date : max($filteredEnd, $date);

            $directionMatches = $direction === null
                || (string) (int) ((float) $row['direction']) === $direction;
            if (($route === null || $routeCode === $route) && $directionMatches) {
                $selectedTransactions += $count;
                $selectedGroups++;
                $selectedDates[$date] = true;
                $selectedStart = $selectedStart === null ? $date : min($selectedStart, $date);
                $selectedEnd = $selectedEnd === null ? $date : max($selectedEnd, $date);
                $hourlyTotals[$hour] += $count;
                $hourlyGroups[$hour]++;
            }
        }
        fclose($handle);

        arsort($routeTotals);
        $hourlyAverages = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourlyAverages[$hour] = $hourlyGroups[$hour] > 0
                ? $hourlyTotals[$hour] / $hourlyGroups[$hour]
                : null;
        }

        return [
            'route_totals' => $routeTotals,
            'route_observation_counts' => $routeObservationCounts,
            'hourly_totals' => $hourlyTotals,
            'hourly_groups' => $hourlyGroups,
            'hourly_averages' => $hourlyAverages,
            'overall_transactions' => $overallTransactions,
            'overall_groups' => $overallGroups,
            'overall_dates' => count($overallDates),
            'selected_transactions' => $selectedTransactions,
            'selected_groups' => $selectedGroups,
            'selected_dates' => count($selectedDates),
            'selected_start_date' => $selectedStart,
            'selected_end_date' => $selectedEnd,
            'source_start_date' => $sourceStart,
            'source_end_date' => $sourceEnd,
            'filtered_start_date' => $filteredStart,
            'filtered_end_date' => $filteredEnd,
        ];
    }

    public function hourlyDemandContext(int $hour): array
    {
        if ($hour < 0 || $hour > 23) {
            throw new RuntimeException('The selected hour must be between 0 and 23.');
        }

        $analytics = $this->observedAnalytics();
        $averages = array_values(array_filter(
            $analytics['hourly_averages'],
            static fn (?float $average): bool => $average !== null
        ));
        sort($averages);

        $selectedAverage = $analytics['hourly_averages'][$hour];
        if ($selectedAverage === null || $averages === []) {
            return [
                'average' => null,
                'groups' => 0,
                'level' => null,
                'low_threshold' => null,
                'high_threshold' => null,
            ];
        }

        [$lowThreshold, $highThreshold] = $this->demandThresholds($averages);

        return [
            'average' => $selectedAverage,
            'groups' => $analytics['hourly_groups'][$hour],
            'level' => $this->classifyDemandValue(
                $selectedAverage,
                $lowThreshold,
                $highThreshold
            ),
            'low_threshold' => $lowThreshold,
            'high_threshold' => $highThreshold,
        ];
    }

    public function routeHourlyContext(string $route, string $direction, int $hour): array
    {
        if ($hour < 0 || $hour > 23) {
            throw new RuntimeException('The selected hour must be between 0 and 23.');
        }

        $routeAnalytics = $this->observedAnalytics($route, direction: $direction);
        $systemAnalytics = $this->observedAnalytics();
        $population = array_values(array_filter(
            $systemAnalytics['hourly_averages'],
            static fn (?float $average): bool => $average !== null
        ));
        sort($population);

        $selectedAverage = $routeAnalytics['hourly_averages'][$hour];
        $thresholds = $population === []
            ? [null, null]
            : $this->demandThresholds($population);

        $alternatives = [];
        foreach ($routeAnalytics['hourly_averages'] as $alternativeHour => $average) {
            if ($alternativeHour !== $hour && $average !== null) {
                $alternatives[] = [
                    'hour' => $alternativeHour,
                    'average' => $average,
                ];
            }
        }
        usort(
            $alternatives,
            static fn (array $left, array $right): int => $left['average'] <=> $right['average']
        );
        $alternative = $alternatives[0] ?? null;

        return [
            'average' => $selectedAverage,
            'groups' => $routeAnalytics['hourly_groups'][$hour],
            'level' => $selectedAverage !== null && $thresholds[0] !== null
                ? $this->classifyDemandValue($selectedAverage, $thresholds[0], $thresholds[1])
                : null,
            'low_threshold' => $thresholds[0],
            'high_threshold' => $thresholds[1],
            'alternative' => $alternative,
            'alternative_is_lower' => $selectedAverage !== null
                && $alternative !== null
                && $alternative['average'] < $selectedAverage,
            'source_start_date' => $systemAnalytics['source_start_date'],
            'source_end_date' => $systemAnalytics['source_end_date'],
        ];
    }

    public function classifyDemandValue(
        float $value,
        float $lowThreshold,
        float $highThreshold
    ): string {
        return $value <= $lowThreshold
            ? 'low'
            : ($value <= $highThreshold ? 'moderate' : 'high');
    }

    private function demandThresholds(array $sortedValues): array
    {
        return [
            $this->percentile($sortedValues, 1 / 3),
            $this->percentile($sortedValues, 2 / 3),
        ];
    }

    private function percentile(array $sortedValues, float $percentile): float
    {
        $position = (count($sortedValues) - 1) * $percentile;
        $lower = (int) floor($position);
        $upper = (int) ceil($position);
        if ($lower === $upper) {
            return $sortedValues[$lower];
        }

        $fraction = $position - $lower;

        return $sortedValues[$lower] * (1 - $fraction)
            + $sortedValues[$upper] * $fraction;
    }

    private function openCsv(string $relativePath)
    {
        $path = base_path($relativePath);
        if (!is_file($path)) {
            throw new RuntimeException("Required analytics dataset is missing: {$path}");
        }
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not read analytics dataset: {$path}");
        }

        return $handle;
    }
}
