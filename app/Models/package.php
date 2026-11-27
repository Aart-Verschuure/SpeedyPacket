<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class package extends Model
{
    protected $casts = [
        'expected_delivery_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    public function status(): BelongsTo
    {
        return $this->belongsTo(status::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(status_log::class);
    }
}
