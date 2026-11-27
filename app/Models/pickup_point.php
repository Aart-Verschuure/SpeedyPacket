<?php

namespace App\Models;

use App\Support\Postcode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $province_id
 * @property string $name
 * @property string $street
 * @property string $house_number
 * @property string $postal_code
 * @property string $city
 * @property string $opening_hours
 */
class pickup_point extends Model
{
    protected $fillable = ['province_id', 'name', 'street', 'house_number', 'postal_code', 'city', 'opening_hours'];

    /**
     * De ophaalpunten die het dichtst bij een postcode liggen. "Dichtbij"
     * betekent hier: het kleinste verschil tussen de cijfers van de postcode.
     * Dat is een benadering, want we hebben geen echte coördinaten.
     *
     * @return Collection<int, self>
     */
    public static function nearest(string $postcode, int $limit = 5): Collection
    {
        $digits = Postcode::digits($postcode);

        return self::query()
            ->with('province')
            ->get()
            ->sortBy(fn (self $point) => abs(Postcode::digits($point->postal_code) - $digits))
            ->take($limit)
            ->values();
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }
}
