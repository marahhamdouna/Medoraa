<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class WorkingHour extends Model
{
    protected $fillable = ['iso_weekday', 'opens_at', 'closes_at'];

    protected static function booted(): void
    {
        static::saving(function (WorkingHour $hours) {
            Validator::make($hours->getAttributes(), [
                'iso_weekday' => 'required|integer|between:1,7',
                'opens_at' => 'required|date_format:H:i,H:i:s',
                'closes_at' => 'required|date_format:H:i,H:i:s|after:opens_at',
            ])->validate();
        });
    }

    public function practice(): BelongsTo
    {
        return $this->belongsTo(Practice::class, 'clinic_doctor_id');
    }
}
