<?php

namespace Tests\Feature;

use App\Models\RouteMetadata;
use App\Models\RouteStop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_observed_hourly_population_and_keeps_model_ready_count_distinct(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('182,520')
            ->assertSee('93,212')
            ->assertSee('11,194')
            ->assertSee('Alternatif waktu historis')
            ->assertSee('Kepadatan kendaraan tidak dapat dinilai')
            ->assertSee('bukan okupansi');
    }

    public function test_route_directory_shows_source_provenance_and_observed_stops_for_selected_period(): void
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
            'data_source' => 'data/raw/transjakarta.csv:tap_in',
        ]);

        $response = $this->get('/routes?search=Pulo%20Gadung&route=4&from=2023-04-13&to=2023-04-14');

        $response->assertOk()
            ->assertSee('Pulo Gadung 2 - Tosari')
            ->assertSee('source_provided_unverified')
            ->assertSee('Asal/tujuan')
            ->assertSee('Pemuda Rawamangun')
            ->assertSee('Moda tidak tersedia pada dataset')
            ->assertSee('2023-04-13');
    }

    public function test_journey_planner_labels_simulated_itinerary_and_keeps_demand_context_historical(): void
    {
        $response = $this->get(
            '/journey-planner?origin=harapan_indah&destination=pulo_gadung&departure_date=2026-03-10&departure_hour=7'
        );

        $response->assertOk()
            ->assertSee('SIMULASI')
            ->assertSee('Simulated boarding point near Harapan Indah, Bekasi')
            ->assertSee('Bukan ramalan')
            ->assertSee('interpolasi linear persentil');

        $this->assertDatabaseCount('predictions', 0);
    }
}
