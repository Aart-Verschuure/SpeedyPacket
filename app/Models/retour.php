<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Een retour. De ontvanger betaalt de retourkosten, brengt het pakket naar
 * het distributiecentrum en daarna gaat het terug naar de verzender.
 *
 * @property int $id
 * @property int $package_id
 * @property Carbon $requested_at
 * @property string $cost
 * @property bool $is_paid
 * @property Carbon|null $received_at
 * @property Carbon|null $returned_at
 * @property Carbon|null $invoiced_at
 * @property-read package $package
 */
class retour extends Model
{
    protected $fillable = ['package_id', 'requested_at', 'cost', 'is_paid', 'received_at', 'returned_at'];

    protected $casts = [
        'requested_at' => 'datetime',
        'cost' => 'decimal:2',
        'is_paid' => 'boolean',
        'received_at' => 'datetime',
        'returned_at' => 'datetime',
        'invoiced_at' => 'datetime',
    ];

    /**
     * De retourcode op de retourbon, bijvoorbeeld "RT-SP482910375618".
     */
    public function code(): string
    {
        return 'RT-'.$this->package->tracking_code;
    }

    /**
     * Waar staat de retour nu?
     */
    public function stage(): string
    {
        return match (true) {
            $this->returned_at !== null => 'Terug bij de verzender',
            $this->received_at !== null => 'Ontvangen in het distributiecentrum',
            $this->is_paid => 'Betaald, breng het pakket naar het distributiecentrum',
            default => 'Aangemeld, nog niet betaald',
        };
    }

    /**
     * @return BelongsTo<package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(package::class);
    }
}
