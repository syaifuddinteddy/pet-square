<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Visit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pet_id', 'visit_date', 'weight_kg', 'temperature_c',
        'anamnesis', 'clinical_findings', 'diagnosis', 'treatment',
        'next_visit_date',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'next_visit_date' => 'date',
        'weight_kg' => 'decimal:2',
        'temperature_c' => 'decimal:1',
    ];

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function treatments(): HasMany
    {
        return $this->hasMany(VisitTreatment::class)->orderBy('sort_order');
    }

    /**
     * Badge color for the follow-up date, matching the list and dashboard.
     */
    public function followUpBadgeColor(): ?string
    {
        if ($this->next_visit_date === null) {
            return null;
        }

        return match (true) {
            $this->next_visit_date->isBefore(today()) => 'danger',
            $this->next_visit_date->lte(today()->addDays(7)) => 'warning',
            default => 'gray',
        };
    }

    /**
     * Short status hint shown under the follow-up date.
     */
    public function followUpStatus(): ?string
    {
        if ($this->next_visit_date === null) {
            return null;
        }

        return match (true) {
            $this->next_visit_date->isBefore(today()) => 'Overdue',
            $this->next_visit_date->isToday() => 'Today',
            $this->next_visit_date->lte(today()->addDays(7)) => 'Due within a week',
            default => null,
        };
    }
}
