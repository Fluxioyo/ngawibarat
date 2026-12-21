<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteMetadata extends Model
{
    protected $fillable = [
        'route_code',
        'route_name',
        'transport_mode',
        'origin',
        'destination',
        'metadata_source',
        'metadata_status',
        'record_type',
        'metadata_verified',
    ];

    protected function casts(): array
    {
        return [
            'metadata_verified' => 'boolean',
        ];
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class);
    }
}
