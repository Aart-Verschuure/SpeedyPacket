<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 */
class province extends Model
{
    protected $fillable = ['name'];

    /**
     * @return HasMany<postcode_range, $this>
     */
    public function postcodeRanges(): HasMany
    {
        return $this->hasMany(postcode_range::class);
    }
}
