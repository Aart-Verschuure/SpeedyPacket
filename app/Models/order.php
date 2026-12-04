<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * user_id is de ontvanger met account. Heeft de ontvanger geen account, dan
 * is user_id leeg en staat het e-mailadres in receiver_email.
 *
 * @property int $id
 * @property int|null $user_id
 * @property Carbon $order_date
 * @property bool $is_paid
 * @property string $receiver_name
 * @property string|null $receiver_email
 * @property string|null $receiver_phone
 * @property string|null $description
 * @property string $delivery_street
 * @property string $delivery_house_number
 * @property string $delivery_city
 * @property string $delivery_postal_code
 * @property Carbon $desired_delivery_date
 * @property string $time_slot
 * @property string $status
 * @property-read User|null $user
 */
class order extends Model
{
    public const TIME_SLOTS = ['morning', 'afternoon', 'evening'];

    /**
     * Zelfde teksten als timeSlotLabels in resources/js/lib/packages.ts.
     */
    public const TIME_SLOT_LABELS = [
        'morning' => 'ochtend (08:00 – 12:00)',
        'afternoon' => 'middag (12:00 – 17:00)',
        'evening' => 'avond (17:00 – 21:00)',
    ];

    protected $fillable = [
        'user_id',
        'order_date',
        'is_paid',
        'receiver_name',
        'receiver_email',
        'receiver_phone',
        'description',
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
     * Het bezorgadres op één regel.
     */
    public function addressLine(): string
    {
        return "{$this->delivery_street} {$this->delivery_house_number}, {$this->delivery_postal_code} {$this->delivery_city}";
    }

    /**
     * De ontvanger (als die een account heeft).
     *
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

    /**
     * Een bestelling heeft in deze applicatie één pakket.
     *
     * @return HasOne<package, $this>
     */
    public function package(): HasOne
    {
        return $this->hasOne(package::class);
    }
}
