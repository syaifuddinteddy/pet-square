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
}
