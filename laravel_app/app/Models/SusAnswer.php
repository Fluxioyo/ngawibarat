<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SusAnswer extends Model
{
    protected $fillable = ['sus_response_id', 'question_number', 'response'];

    public function response(): BelongsTo
    {
        return $this->belongsTo(SusResponse::class, 'sus_response_id');
    }
}
