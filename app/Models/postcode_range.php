<?php

namespace App\Models;

use App\Support\Postcode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $province_id
 * @property int $from
 * @property int $to
 */
class postcode_range extends Model
{
    protected $fillable = ['province_id', 'from', 'to'];

    /**
     * Zoekt de provincie waar een postcode bij hoort.
     */
    public static function provinceFor(string $postcode): ?province
    {
        $digits = Postcode::digits($postcode);

        return self::query()
            ->where('from', '<=', $digits)
            ->where('to', '>=', $digits)
            ->first()
            ?->province;
    }

    /**
     * @return BelongsTo<province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(province::class);
    }
}
