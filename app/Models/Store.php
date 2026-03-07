<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'city',
        'timezone',
    ];

    /**
     * Get the daily metrics for the store.
     */
    public function dailyMetrics(): HasMany
    {
        return $this->hasMany(DailyMetric::class);
    }

    /**
     * Get the hourly metrics for the store.
     */
    public function hourlyMetrics(): HasMany
    {
        return $this->hasMany(HourlyMetric::class);
    }

    /**
     * Get the users assigned to the store.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
