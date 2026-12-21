<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SusResponse extends Model
{
    protected $fillable = ['respondent_key', 'sus_score'];

    protected function casts(): array
    {
        return ['sus_score' => 'float'];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SusAnswer::class);
    }
}
