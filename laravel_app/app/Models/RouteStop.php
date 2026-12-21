<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteStop extends Model
{
    protected $fillable = [
        'route_metadata_id',
        'direction',
        'observation_type',
        'stop_id',
        'stop_name',
        'sequence',
        'observation_count',
        'metadata_status',
        'data_source',
        'latitude',
        'longitude',
        'coordinate_status',
        'coordinate_source',
    ];

    public function routeMetadata(): BelongsTo
    {
        return $this->belongsTo(RouteMetadata::class);
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sequence' => 'integer',
            'observation_count' => 'integer',
        ];
    }
}
