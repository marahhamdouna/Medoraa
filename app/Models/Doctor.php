<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @mixin IdeHelperDoctor
 */
class Doctor extends Model
{
    use HasFactory;

    protected $hidden = ['applications', 'latestApplication', 'direct_hours', 'direct_minutes', 'leaves', 'profile_photo_path'];

    protected $appends = ['profile_photo_url'];

    protected $casts = ['direct_hours' => 'array'];

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->profile_photo_path
            ? route('doctors.photo', ['doctor' => $this->id, 'version' => pathinfo($this->profile_photo_path, PATHINFO_FILENAME)], absolute: false)
            : null);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(DoctorLeave::class);
    }

    protected $fillable = ['user_id', 'speciality', 'qualification'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function practices(): HasMany
    {
        return $this->hasMany(Practice::class);
    }

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class)->withTimestamps();
    }

    public function bookableClinics(): BelongsToMany
    {
        return $this->clinics()->wherePivot('is_active', true)->where('clinics.is_active', true);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(DoctorApplication::class);
    }

    public function latestApplication(): HasOne
    {
        return $this->hasOne(DoctorApplication::class)->latestOfMany();
    }

    public function scopeApproved(Builder $query): void
    {
        $query->whereHas('latestApplication', fn (Builder $q) => $q->where('status', 'approved'));
    }

    public function isApproved(): bool
    {
        return $this->latestApplication?->status === 'approved';
    }

    public function credentialsLocked(): bool
    {
        return ! $this->latestApplication?->legacy
            && in_array($this->latestApplication?->status, ['pending', 'approved'], true);
    }

    public function scopeForDirectory(Builder $query): void
    {
        $query->approved()->with(['user:id,name', 'bookableClinics:clinics.id,name,city,address'])
            ->withExists('practices');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
