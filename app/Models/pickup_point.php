<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Een echt ophaalpunt uit OpenStreetMap (zie App\Services\PickupPointService).
 *
 * @property int $id
 * @property string|null $osm_id
 * @property int $province_id
 * @property string $name
 * @property string $street
 * @property string $house_number
 * @property string $postal_code
 * @property string $city
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $opening_hours
 */
class pickup_point extends Model
{
    protected $fillable = ['osm_id', 'province_id', 'name', 'street', 'house_number', 'postal_code', 'city', 'latitude', 'longitude', 'opening_hours'];

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }
}
