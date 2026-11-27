<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class status_log extends Model
{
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
}
