<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Een rit van een koerier in een rayon (provincie) op een dag.
 *
 * @property int $id
 * @property int $courier_id
 * @property int $province_id
 * @property Carbon $date
 * @property-read User $courier
 * @property-read province $province
 */
class trip extends Model
{
    protected $fillable = ['courier_id', 'province_id', 'date'];

    protected $casts = [
        'date' => 'date',
    ];

    /**
     * De rit van vandaag van deze koerier in deze provincie.
     */
    public static function today(User $courier, int $provinceId): self
    {
        return self::query()->firstOrCreate([
            'courier_id' => $courier->id,
            'province_id' => $provinceId,
            'date' => today()->toDateString(),
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }

    /**
     * @return HasMany<package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(package::class);
    }
}
