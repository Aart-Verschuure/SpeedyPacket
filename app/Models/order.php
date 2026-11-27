<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $order_date
 * @property bool $is_paid
 * @property string $receiver_name
 * @property string $delivery_street
 * @property string $delivery_house_number
 * @property string $delivery_city
 * @property string $delivery_postal_code
 * @property Carbon $desired_delivery_date
 * @property string $time_slot
 * @property string $status
 */
class order extends Model
{
    public const TIME_SLOTS = ['morning', 'afternoon', 'evening'];

    protected $fillable = [
        'user_id',
        'order_date',
        'is_paid',
        'receiver_name',
        'delivery_street',
        'delivery_house_number',
        'delivery_city',
        'delivery_postal_code',
        'desired_delivery_date',
        'time_slot',
        'status',
    ];

    protected $casts = [
        'order_date' => 'datetime',
        'is_paid' => 'boolean',
        'desired_delivery_date' => 'date',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(package::class);
    }
}
