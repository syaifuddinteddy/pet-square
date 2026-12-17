<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisitTreatment extends Model
{
    protected $fillable = [
        'visit_id', 'kind', 'quantity', 'quantity_unit',
        'times_per_day', 'amount_per_dose', 'instructions', 'sort_order',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'amount_per_dose' => 'decimal:2',
        'times_per_day' => 'integer',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TreatmentItem::class)->orderBy('sort_order');
    }

    /** "10 cap, 1 cap per time, 2x a day" -> 5 days. Null when data is incomplete. */
    public function getDurationDaysAttribute(): ?float
    {
        $perDay = (float) $this->amount_per_dose * (int) $this->times_per_day;

        if (! $this->quantity || $perDay <= 0) {
            return null;
        }

        return round((float) $this->quantity / $perDay, 1);
    }
}
