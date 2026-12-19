<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Validator;

class Practice extends Model
{
    protected $table = 'clinic_doctor';

    protected $fillable = ['doctor_id', 'clinic_id', 'is_active', 'duration_minutes', 'consultation_fee', 'currency'];

    protected $casts = ['is_active' => 'boolean', 'consultation_fee' => 'decimal:3'];

    protected static function booted(): void
    {
        static::saving(function (Practice $practice) {
            Validator::make($practice->getAttributes(), [
                'duration_minutes' => 'nullable|integer|between:1,1440',
                'consultation_fee' => 'nullable|required_with:currency|numeric|between:0,999999999.999',
                'currency' => 'nullable|required_with:consultation_fee|regex:/^[A-Z]{3}$/',
            ])->validate();
        });
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class, 'clinic_doctor_id');
    }

    public function closures(): HasMany
    {
        return $this->hasMany(PracticeClosure::class, 'clinic_doctor_id');
    }
}
