<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Een sleutel voor de beveiligde facturatie-API. We bewaren alleen de
 * SHA-256 hash; de sleutel zelf wordt één keer getoond bij het aanmaken.
 *
 * @property int $id
 * @property string $name
 * @property string $key_hash
 * @property Carbon|null $last_used_at
 * @property Carbon|null $revoked_at
 */
class api_key extends Model
{
    protected $fillable = ['name', 'key_hash', 'last_used_at', 'revoked_at'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * Maakt een nieuwe sleutel aan.
     *
     * @return array{0: self, 1: string} het model en de sleutel in leesbare vorm
     */
    public static function generate(string $name): array
    {
        $plain = 'sp_'.Str::random(48);

        $key = self::query()->create([
            'name' => $name,
            'key_hash' => hash('sha256', $plain),
        ]);

        return [$key, $plain];
    }

    /**
     * Zoekt een geldige (niet ingetrokken) sleutel.
     */
    public static function findActive(string $plain): ?self
    {
        return self::query()
            ->where('key_hash', hash('sha256', $plain))
            ->whereNull('revoked_at')
            ->first();
    }
}
