<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Pet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'species', 'breed', 'sex', 'is_neutered',
        'birth_date', 'birth_date_estimated',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'birth_date_estimated' => 'boolean',
        'is_neutered' => 'boolean',
    ];

    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(Owner::class, 'pet_owner')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->orderByDesc('visit_date');
    }

    /** Age is calculated, never stored. Example: "2 years 3 months" */
    protected function age(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->birth_date) {
                return null;
            }
            $diff = $this->birth_date->diff(now());
            $text = trim(
                ($diff->y ? $diff->y.' year'.($diff->y > 1 ? 's' : '').' ' : '').
                ($diff->m ? $diff->m.' month'.($diff->m > 1 ? 's' : '') : '')
            );

            return ($this->birth_date_estimated ? '~' : '').($text ?: 'less than 1 month');
        });
    }

    /**
     * Helper for the form: owner says "about 2 years and 3 months"
     * -> returns an estimated birth date.
     */
    public static function birthDateFromAge(int $years = 0, int $months = 0): Carbon
    {
        return now()->subYears($years)->subMonths($months)->startOfMonth();
    }
}
