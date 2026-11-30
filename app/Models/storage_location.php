<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Een plank in een rek in het distributiecentrum. Elke provincie heeft
 * een eigen rek, zodat alle pakketten voor één rayon bij elkaar staan.
 *
 * @property int $id
 * @property int $distribution_center_id
 * @property int $province_id
 * @property string $side
 * @property int $rack
 * @property int $shelf
 * @property int $capacity
 * @property-read province $province
 * @property-read distribution_center $distributionCenter
 */
class storage_location extends Model
{
    /**
     * Zoveel pakketten passen er op één plank.
     */
    public const SHELF_CAPACITY = 10;

    /**
     * Zoveel planken heeft een rek. Is het rek vol, dan komen er planken bij.
     */
    public const SHELVES_PER_RACK = 6;

    protected $fillable = ['distribution_center_id', 'province_id', 'side', 'rack', 'shelf', 'capacity'];

    /**
     * Zoekt automatisch een plek voor het pakket: het rek van de provincie
     * van de ontvanger, op de eerste plank waar nog ruimte is.
     *
     * De provincies zijn verdeeld over links (oneven) en rechts (even):
     * provincie 1 → links rek 1, provincie 2 → rechts rek 1, provincie 3 → links rek 2, enz.
     */
    public static function assign(package $package, distribution_center $center): self
    {
        $index = $package->province_id - 1;
        $side = $index % 2 === 0 ? 'left' : 'right';
        $rack = intdiv($index, 2) + 1;

        $shelf = 1;

        while (true) {
            $location = self::query()->firstOrCreate(
                [
                    'distribution_center_id' => $center->id,
                    'province_id' => $package->province_id,
                    'side' => $side,
                    'rack' => $rack,
                    'shelf' => $shelf,
                ],
                ['capacity' => self::SHELF_CAPACITY],
            );

            $used = $location->packages()->whereKeyNot($package->id)->count();

            // Na 50 planken stoppen we met zoeken, zodat dit nooit eindeloos doorloopt.
            if ($used < $location->capacity || $shelf >= 50) {
                return $location;
            }

            $shelf++;
        }
    }

    /**
     * Bijvoorbeeld "Zeeland – links – rek 6 – plank 4".
     */
    public function label(): string
    {
        $side = $this->side === 'left' ? 'links' : 'rechts';

        return "{$this->province->name} – {$side} – rek {$this->rack} – plank {$this->shelf}";
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }

    /**
     * @return BelongsTo<distribution_center, $this>
     */
    public function distributionCenter(): BelongsTo
    {
        return $this->belongsTo(distribution_center::class);
    }

    /**
     * @return HasMany<package, $this>
     */
    public function packages(): HasMany
    {
        return $this->hasMany(package::class, 'storage_id');
    }
}
