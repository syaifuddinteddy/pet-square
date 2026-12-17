<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentItem extends Model
{
    protected $fillable = ['visit_treatment_id', 'drug_id', 'dose_amount', 'dose_unit', 'sort_order'];

    protected $casts = ['dose_amount' => 'decimal:2'];

    public function treatment(): BelongsTo
    {
        return $this->belongsTo(VisitTreatment::class, 'visit_treatment_id');
    }

    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class);
    }
}
