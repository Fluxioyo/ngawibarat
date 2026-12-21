<?php

namespace Database\Seeders;

use App\Models\RouteMetadata;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RouteReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $routesPath = base_path('../data/reference/transjakarta_route_metadata.csv');
        $stopsPath = base_path('../data/reference/transjakarta_route_stops.csv');

        $this->insertRoutes($routesPath);
        $this->upsertStops($stopsPath);
    }

    private function insertRoutes(string $path): void
    {
        $handle = $this->openCsv($path);
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException("Route metadata CSV is empty: {$path}");
        }

        $now = now();
        $batch = [];
        while (($values = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $values);
            $batch[] = [
                'route_code' => $row['route_code'],
                'route_name' => $row['route_name'] ?: null,
                'metadata_source' => $row['metadata_source'],
                'metadata_status' => $row['metadata_status'],
                'record_type' => $row['record_type'],
                'metadata_verified' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($batch) === 100) {
                DB::table('route_metadata')->insertOrIgnore($batch);
                $batch = [];
            }
        }
        fclose($handle);

        if ($batch !== []) {
            DB::table('route_metadata')->insertOrIgnore($batch);
        }
    }

    private function upsertStops(string $path): void
    {
        $routeIds = RouteMetadata::query()->pluck('id', 'route_code');
        $handle = $this->openCsv($path);
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new RuntimeException("Route stops CSV is empty: {$path}");
        }

        $now = now();
        $batch = [];
        while (($values = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $values);
            $routeId = $routeIds->get($row['route_code']);
            if ($routeId === null) {
                fclose($handle);
                throw new RuntimeException(
                    "Stop references an unknown route code: {$row['route_code']}"
                );
            }

            $batch[] = [
                'route_metadata_id' => $routeId,
                'direction' => $row['direction'] ?: 'unknown',
                'observation_type' => $row['observation_type'],
                'stop_id' => $row['stop_id'],
                'stop_name' => $row['stop_name'],
                'sequence' => (int) $row['sequence'],
                'observation_count' => (int) $row['observation_count'],
                'metadata_status' => $row['metadata_status'],
                'data_source' => $row['data_source'],
                'latitude' => $row['latitude'] !== '' ? (float) $row['latitude'] : null,
                'longitude' => $row['longitude'] !== '' ? (float) $row['longitude'] : null,
                'coordinate_status' => $row['coordinate_status'],
                'coordinate_source' => $row['coordinate_source'] ?: null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($batch) === 500) {
                $this->saveStops($batch);
                $batch = [];
            }
        }
        fclose($handle);

        if ($batch !== []) {
            $this->saveStops($batch);
        }
    }

    private function saveStops(array $batch): void
    {
        DB::table('route_stops')->upsert(
            $batch,
            ['route_metadata_id', 'direction', 'observation_type', 'stop_id', 'sequence'],
            [
                'stop_name',
                'observation_count',
                'metadata_status',
                'data_source',
                'latitude',
                'longitude',
                'coordinate_status',
                'coordinate_source',
                'updated_at',
            ]
        );
    }

    private function openCsv(string $path)
    {
        if (!is_file($path)) {
            throw new RuntimeException("Route reference CSV is missing: {$path}");
        }
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException("Could not read route reference CSV: {$path}");
        }

        return $handle;
    }
}
