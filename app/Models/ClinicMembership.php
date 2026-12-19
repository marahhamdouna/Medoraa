<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ClinicMembership extends Model
{
    protected $fillable = ['user_id', 'role', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (self $member) {
            if (! in_array($member->role, ['manager', 'reception'], true) ||
                ! User::whereKey($member->user_id)->where('role', Role::STAFF)->exists()) {
                throw ValidationException::withMessages(['user_id' => __('admin.staff')]);
            }
        });
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
