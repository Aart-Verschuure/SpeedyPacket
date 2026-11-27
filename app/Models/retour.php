<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $package_id
 * @property Carbon $requested_at
 * @property string $cost
 * @property bool $is_paid
 */
class retour extends Model
{
    protected $fillable = ['package_id', 'requested_at', 'cost', 'is_paid'];

    protected $casts = [
        'requested_at' => 'datetime',
        'cost' => 'decimal:2',
        'is_paid' => 'boolean',
    ];

    /**
     * @return BelongsTo<package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(package::class);
    }
}
