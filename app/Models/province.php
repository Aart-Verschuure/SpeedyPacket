<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property int|null $distribution_center_id het centrum dat pakketten voor deze provincie verwerkt
 */
class province extends Model
{
    protected $fillable = ['name', 'distribution_center_id'];

    /**
     * @return BelongsTo<distribution_center, $this>
     */
    public function distributionCenter(): BelongsTo
    {
        return $this->belongsTo(distribution_center::class);
    }

    /**
     * @return HasMany<postcode_range, $this>
     */
    public function postcodeRanges(): HasMany
    {
        return $this->hasMany(postcode_range::class);
    }
}
