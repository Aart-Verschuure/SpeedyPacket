<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Een afwijking in het proces, vastgelegd door de koerier of het
 * distributiecentrum.
 *
 * @property int $id
 * @property int $package_id
 * @property int $reported_by
 * @property string $type
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property-read User $reporter
 */
class deviation extends Model
{
    /**
     * De soorten afwijkingen uit het PvE, plus "anders".
     */
    public const TYPES = [
        'not_home' => 'Ontvanger is niet thuis',
        'returning' => 'Pakket gaat weer terug',
        'not_available' => 'Wel besteld, maar nog niet leverbaar',
        'broken' => 'Pakket is halverwege kapotgegaan',
        'other' => 'Anders',
    ];

    protected $fillable = ['package_id', 'reported_by', 'type', 'notes'];

    public function label(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * @return BelongsTo<package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(package::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
