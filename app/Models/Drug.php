<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Drug extends Model
{
    protected $fillable = ['name', 'default_unit', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function treatmentItems(): HasMany
    {
        return $this->hasMany(TreatmentItem::class);
    }
}
