<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $order_id
 * @property int $sender_id
 * @property int $status_id
 * @property int $province_id
 * @property string $package_number
 * @property string $tracking_code
 * @property string $weight_kg
 * @property int $length_cm
 * @property int $width_cm
 * @property int $height_cm
 * @property string $price
 * @property Carbon|null $expected_delivery_date
 * @property string|null $delivered_to
 * @property string|null $delivered_note
 * @property Carbon|null $delivered_at
 * @property Carbon|null $created_at
 */
class package extends Model
{
    protected $fillable = [
        'order_id',
        'sender_id',
        'status_id',
        'province_id',
        'package_number',
        'tracking_code',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'price',
        'expected_delivery_date',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:2',
        'price' => 'decimal:2',
        'expected_delivery_date' => 'date',
        'delivered_at' => 'datetime',
    ];

    /**
     * Maakt een unieke trackingcode, bijvoorbeeld "SP482910375618".
     */
    public static function generateTrackingCode(): string
    {
        do {
            $code = 'SP'.random_int(100000, 999999).random_int(100000, 999999);
        } while (self::query()->where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Maakt een uniek pakketnummer, bijvoorbeeld "PKG-20261127-4821".
     */
    public static function generatePackageNumber(): string
    {
        do {
            $number = 'PKG-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (self::query()->where('package_number', $number)->exists());

        return $number;
    }

    /**
     * Mag de klant deze zending nog wijzigen of annuleren?
     * Dat kan zolang het pakket nog niet door de verzender is verwerkt.
     */
    public function isEditable(): bool
    {
        return $this->status->step() <= status::LAST_EDITABLE_STEP;
    }

    /**
     * Kan er voor dit pakket een retour worden aangemeld?
     */
    public function canRequestRetour(): bool
    {
        return $this->delivered_at !== null && ! $this->retour()->exists();
    }

    /**
     * @return BelongsTo<order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(status::class);
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }

    /**
     * @return HasMany<status_log, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(status_log::class);
    }

    /**
     * @return HasOne<retour, $this>
     */
    public function retour(): HasOne
    {
        return $this->hasOne(retour::class);
    }
}
