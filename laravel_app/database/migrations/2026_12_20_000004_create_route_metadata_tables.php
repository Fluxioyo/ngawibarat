<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('route_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('route_code', 64)->unique();
            $table->string('route_name')->nullable();
            $table->string('transport_mode')->nullable();
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->string('metadata_source')->nullable();
            $table->string('metadata_status')->default('unverified');
            $table->string('record_type')->default('historical_source');
            $table->boolean('metadata_verified')->default(false);
            $table->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_metadata_id')
                ->constrained('route_metadata')
                ->cascadeOnDelete();
            $table->string('direction', 16)->default('unknown');
            $table->string('observation_type', 16);
            $table->string('stop_id', 64);
            $table->string('stop_name');
            $table->integer('sequence')->default(-1);
            $table->unsignedInteger('observation_count')->default(1);
            $table->string('metadata_status')->default('source_observed_sample');
            $table->string('data_source')->nullable();
            $table->timestamps();
            $table->unique(
                ['route_metadata_id', 'direction', 'observation_type', 'stop_id', 'sequence'],
                'route_stops_source_observation_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('route_metadata');
    }
};
