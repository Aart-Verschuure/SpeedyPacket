<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $max_weight_kg
 * @property int $max_size_cm
 * @property string $price
 */
class price_rate extends Model
{
    protected $fillable = ['max_weight_kg', 'max_size_cm', 'price'];

    protected $casts = [
        'max_weight_kg' => 'decimal:2',
        'price' => 'decimal:2',
    ];

    /**
     * Zoekt het goedkoopste tarief waar het pakket in past. De langste
     * zijde van het pakket mag niet groter zijn dan max_size_cm.
     */
    public static function forPackage(float $weightKg, int $length, int $width, int $height): ?self
    {
        $longestSide = max($length, $width, $height);

        return self::query()
            ->where('max_weight_kg', '>=', $weightKg)
            ->where('max_size_cm', '>=', $longestSide)
            ->orderBy('price')
            ->first();
    }
}
