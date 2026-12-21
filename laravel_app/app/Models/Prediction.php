<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prediction extends Model
{
    protected $fillable = [
        'route',
        'direction',
        'prediction_date',
        'hour',
        'predicted_passenger_demand',
        'model_name',
        'lag_1',
        'lag_24',
        'rolling_3',
    ];

    protected function casts(): array
    {
        return [
            'prediction_date' => 'date',
            'predicted_passenger_demand' => 'float',
            'lag_1' => 'float',
            'lag_24' => 'float',
            'rolling_3' => 'float',
        ];
    }
}
