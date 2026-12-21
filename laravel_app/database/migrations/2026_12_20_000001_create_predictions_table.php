<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->string('route');
            $table->unsignedTinyInteger('direction');
            $table->date('prediction_date');
            $table->unsignedTinyInteger('hour');
            $table->float('predicted_passenger_demand');
            $table->string('model_name');
            $table->float('lag_1')->nullable();
            $table->float('lag_24')->nullable();
            $table->float('rolling_3')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
