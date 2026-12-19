<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Services\DoctorSchedule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @mixin IdeHelperAppointment
 */
class Appointment extends Model
{
    use HasFactory;

    protected $hidden = ['clinicalRecord'];

    public function clinicalRecord()
    {
        return $this->hasOne(ClinicalRecord::class);
    }

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'patient_id',
        'starts_at', 'finishes_at', 'feedback', 'rating',
        'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'finishes_at' => 'datetime',
        'status' => AppointmentStatus::class,
    ];

    protected static function booted(): void
    {
        static::created(fn (Appointment $visit) => VisitAlert::record($visit, created: true));
        static::updated(fn (Appointment $visit) => VisitAlert::record($visit));
        static::deleted(fn (Appointment $visit) => VisitAlert::record($visit, true));

        static::saving(function (Appointment $appointment) {
            $doctor = Doctor::query()->lockForUpdate()->findOrFail($appointment->doctor_id);

            if ($appointment->exists && $appointment->isDirty(['doctor_id', 'patient_id', 'clinic_id', 'starts_at', 'finishes_at', 'status'])) {
                $appointment->shared_at = null;
                if ($appointment->status !== AppointmentStatus::COMPLETED) {
                    $appointment->checked_in_at = null;
                }
                if ($appointment->clinicalRecord()->exists() && ($appointment->isDirty(['doctor_id', 'patient_id', 'clinic_id', 'starts_at', 'finishes_at']) || $appointment->status !== AppointmentStatus::COMPLETED)) {
                    throw ValidationException::withMessages(['status' => 'This visit already has a medical record.']);
                }
            }
            // Existing visits can still be closed or cancelled after a clinic stops booking.
            if ($appointment->isDirty(['doctor_id', 'clinic_id', 'starts_at']) ||
                ($appointment->isDirty('status') && $appointment->status === AppointmentStatus::SCHEDULED)) {
                if (! $doctor->isApproved()) {
                    throw ValidationException::withMessages(['doctor_id' => __('admin.unapproved')]);
                }
                $valid = $appointment->clinic_id === null
                    ? ! $doctor->practices()->exists()
                    : $doctor->bookableClinics()->whereKey($appointment->clinic_id)->lockForUpdate()->exists();
                if (! $valid) {
                    throw ValidationException::withMessages(['clinic_id' => __('admin.invalid_clinic')]);
                }
                if ($appointment->status === AppointmentStatus::SCHEDULED && $appointment->starts_at->isFuture()) {
                    $day = DoctorSchedule::available($doctor, $appointment->clinic_id, $appointment->starts_at, $appointment->id);
                    if ($appointment->starts_at->second || ! in_array($appointment->starts_at->format('H:i'), $day['slots'], true)) {
                        throw ValidationException::withMessages(['time' => __('admin.conflict')]);
                    }
                    $appointment->finishes_at = $appointment->starts_at->copy()->addMinutes($day['duration']);
                }
            }
            if ($appointment->status !== AppointmentStatus::CANCELLED && static::query()
                ->where('doctor_id', $appointment->doctor_id)
                ->where('starts_at', $appointment->starts_at)
                ->where('status', '!=', AppointmentStatus::CANCELLED->value)->lockForUpdate()
                ->when($appointment->exists, fn ($query) => $query->whereKeyNot($appointment->id))
                ->exists()) {
                throw ValidationException::withMessages([
                    'time' => __('admin.conflict'),
                ]);
            }
        });
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
