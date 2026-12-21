<?php

namespace Tests\Feature;

use App\Models\RouteMetadata;
use App\Models\RouteStop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmartNearbyTransitTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_explains_voluntary_browser_location_and_historical_demand_limits(): void
    {
        $this->get('/smart-nearby-transit')
            ->assertOk()
            ->assertSee('Gunakan Lokasi Saya')
            ->assertSee('Izin lokasi hanya diminta setelah Anda menekan tombol lokasi')
            ->assertSee('tetap di browser')
            ->assertSee('tidak mewakili jumlah penumpang yang sedang menunggu')
            ->assertSee('Coba Demo: Harapan Indah, Bekasi')
            ->assertSee('Transit Terdekat Pintar');
    }

    public function test_stop_endpoint_returns_only_source_coordinates_and_unverified_route_modes_as_null(): void
    {
        $route = RouteMetadata::create([
            'route_code' => '4',
            'route_name' => 'Pulo Gadung 2 - Tosari',
            'metadata_source' => 'data/raw/transjakarta.csv:corridorName',
            'metadata_status' => 'source_provided_unverified',
            'record_type' => 'historical_source',
            'metadata_verified' => false,
        ]);
        RouteStop::create([
            'route_metadata_id' => $route->id,
            'direction' => '0',
            'observation_type' => 'tap_in',
            'stop_id' => 'P00167',
            'stop_name' => 'Pemuda Rawamangun',
            'sequence' => 12,
            'observation_count' => 14,
            'metadata_status' => 'source_observed_sample',
            'data_source' => 'data/raw/transjakarta.csv:tapInStopsName',
            'latitude' => -6.193598,
            'longitude' => 106.97335,
            'coordinate_status' => 'source_reported_unverified',
            'coordinate_source' => 'data/raw/transjakarta.csv:tapInStopsLat/tapInStopsLon',
        ]);

        $this->getJson('/nearby-transit/stops')
            ->assertOk()
            ->assertJsonPath('stops.0.id', 'P00167')
            ->assertJsonPath('stops.0.coordinate_status', 'source_reported_unverified')
            ->assertJsonPath('stops.0.routes.0.code', '4')
            ->assertJsonPath('stops.0.routes.0.directions.0', '0')
            ->assertJsonPath('stops.0.routes.0.transport_mode', null)
            ->assertJsonMissingPath('stops.0.user_location');
    }

    public function test_demand_uses_route_hour_model_input_without_location_coordinates(): void
    {
        RouteMetadata::create([
            'route_code' => '4',
            'route_name' => 'Pulo Gadung 2 - Tosari',
            'metadata_source' => 'data/raw/transjakarta.csv:corridorName',
            'metadata_status' => 'source_provided_unverified',
            'record_type' => 'historical_source',
            'metadata_verified' => false,
        ]);
        Http::fake([
            '*routes' => Http::response(['routes' => ['4']]),
            '*predict' => Http::response([
                'success' => true,
                'prediction' => [
                    'route' => '4',
                    'direction' => 0,
                    'predicted_passenger_demand' => 123.5,
                    'unit' => 'tap-in transactions/hour',
                ],
                'model' => ['name' => 'test-route-hour-model'],
            ]),
        ]);

        $this->getJson('/nearby-transit/demand?route=4&direction=0&date=2026-12-21&hour=7')
            ->assertOk()
            ->assertJsonPath('demand.value', 123.5)
            ->assertJsonPath('demand.basis', 'Estimasi model FastAPI per rute dan jam')
            ->assertJsonPath('demand.unit', 'transaksi tap-in tercatat/jam')
            ->assertJsonPath('route', '4');

        Http::assertSent(function ($request): bool {
            return str_ends_with($request->url(), '/predict')
                && $request['route'] === '4'
                && $request['direction'] === 0
                && $request['date'] === '2026-12-21'
                && $request['hour'] === 7
                && !array_key_exists('latitude', $request->data())
                && !array_key_exists('longitude', $request->data());
        });
        $this->assertDatabaseCount('predictions', 0);
    }

    public function test_unsupported_model_route_uses_historical_route_direction_hours(): void
    {
        RouteMetadata::create([
            'route_code' => 'JAK.40',
            'route_name' => 'Source route',
            'metadata_source' => 'data/raw/transjakarta.csv:corridorName',
            'metadata_status' => 'source_provided_unverified',
            'record_type' => 'historical_source',
            'metadata_verified' => false,
        ]);
        Http::fake([
            '*routes' => Http::response(['routes' => ['4']]),
            '*predict' => Http::response([], 500),
        ]);

        $this->getJson('/nearby-transit/demand?route=JAK.40&direction=1&date=2026-12-21&hour=7')
            ->assertOk()
            ->assertJsonPath('demand.basis', 'Rata-rata historis rute, arah, dan jam')
            ->assertJsonPath('demand.model_status', 'route_not_supported')
            ->assertJsonPath('history.observed_groups', 22)
            ->assertJsonPath('alternative.hour', 10)
            ->assertJsonPath('alternative.is_lower', true);

        $this->assertCount(1, Http::recorded());
        $this->assertDatabaseCount('predictions', 0);
    }

    public function test_unavailable_model_catalogue_is_reported_with_historical_context(): void
    {
        RouteMetadata::create([
            'route_code' => 'JAK.40',
            'route_name' => 'Source route',
            'metadata_source' => 'data/raw/transjakarta.csv:corridorName',
            'metadata_status' => 'source_provided_unverified',
            'record_type' => 'historical_source',
            'metadata_verified' => false,
        ]);
        Http::fake([
            '*routes' => static function () {
                throw new ConnectionException('AI service is unavailable.');
            },
        ]);

        $this->getJson('/nearby-transit/demand?route=JAK.40&direction=1&date=2026-12-21&hour=7')
            ->assertOk()
            ->assertJsonPath('demand.basis', 'Rata-rata historis rute, arah, dan jam')
            ->assertJsonPath('demand.model_status', 'unavailable')
            ->assertJsonPath('history.observed_groups', 22);

        $this->assertDatabaseCount('predictions', 0);
    }
}
