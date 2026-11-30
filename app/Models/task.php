<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Een taak die de coördinator aan een magazijnmedewerker geeft.
 *
 * @property int $id
 * @property int $coordinator_id
 * @property int $employee_id
 * @property string $description
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property-read User $coordinator
 * @property-read User $employee
 */
class task extends Model
{
    protected $fillable = ['coordinator_id', 'employee_id', 'description', 'completed_at'];

    protected $casts = [
        'completed_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    /**
     * De pakketten waar de taak over gaat.
     *
     * @return BelongsToMany<package, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(package::class, 'package_tasks')->withTimestamps();
    }
}
