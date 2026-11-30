<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $package_id
 * @property int $status_id
 * @property int $user_id
 * @property string $source
 */
class status_log extends Model
{
    protected $fillable = ['package_id', 'status_id', 'user_id', 'source'];

    /**
     * @return BelongsTo<package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(package::class);
    }

    /**
     * @return BelongsTo<status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(status::class);
    }

    /**
     * Wie de status heeft gezet.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
