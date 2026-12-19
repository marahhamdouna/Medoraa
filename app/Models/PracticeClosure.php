<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class PracticeClosure extends Model
{
    protected $fillable = ['starts_at', 'ends_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (PracticeClosure $closure) {
            Validator::make($closure->getAttributes(), [
                'starts_at' => 'required|date',
                'ends_at' => 'required|date|after:starts_at',
            ])->validate();
        });
    }

    public function practice(): BelongsTo
    {
        return $this->belongsTo(Practice::class, 'clinic_doctor_id');
    }
}
