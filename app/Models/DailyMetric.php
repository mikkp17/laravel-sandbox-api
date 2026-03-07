<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyMetric extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'store_id',
        'date',
        'footfall',
        'transactions',
        'revenue_cents',
        'conversion_rate',
        'avg_basket_value_cents',
        'data_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'conversion_rate' => 'decimal:4',
        ];
    }

    /**
     * Get the store that owns the metric.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
