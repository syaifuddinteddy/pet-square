<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Owner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'phone', 'address'];

    public function pets(): BelongsToMany
    {
        return $this->belongsToMany(Pet::class, 'pet_owner')
            ->withPivot('is_primary')
            ->withTimestamps();
    }
}
