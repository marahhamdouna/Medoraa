<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicalRecord extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['content'];

    protected $casts = ['content' => 'encrypted:array', 'published_at' => 'datetime'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
