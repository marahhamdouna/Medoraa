<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;

class VisitAlert extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['user_id'];

    protected $casts = ['starts_at' => 'datetime', 'previous_at' => 'datetime', 'read_at' => 'datetime'];

    public static function record(Appointment $visit, bool $deleted = false, bool $created = false): void
    {
        if (! $deleted && ! $created && ! $visit->wasChanged(['starts_at', 'clinic_id', 'doctor_id', 'patient_id', 'status'])) {
            return;
        }
        $status = $visit->status->value;
        if ($deleted && $status !== 'scheduled') {
            return;
        }
        $old = $visit->getOriginal();
        $reassigned = ! $created && ! $deleted && $visit->wasChanged(['doctor_id', 'patient_id']);
        if ($reassigned && $old['status'] === AppointmentStatus::SCHEDULED) {
            $oldDoctor = Doctor::findOrFail($old['doctor_id'])->user;
            $oldPatient = Patient::findOrFail($old['patient_id'])->user;
            foreach ([['doctor_id', $oldDoctor, $oldPatient], ['patient_id', $oldPatient, $oldDoctor]] as [$key,$recipient,$other]) {
                if ($visit->wasChanged($key)) {
                    static::create(['user_id' => $recipient->id, 'event' => 'cancelled', 'counterpart' => $other->name,
                        'clinic' => Clinic::find($old['clinic_id'] ?? null)?->name, 'starts_at' => $old['starts_at']]);
                }
            }
        }
        $event = match (true) {
            $deleted => 'cancelled',
            $status !== 'scheduled' => $status,
            $created || $visit->wasChanged('status') => 'booked',
            default => 'rescheduled',
        };
        $doctor = Doctor::find($visit->doctor_id)->user;
        $patient = Patient::find($visit->patient_id)->user;
        $clinic = Clinic::find($visit->clinic_id)?->name;

        foreach ([['doctor_id', $doctor, $patient], ['patient_id', $patient, $doctor]] as [$key,$recipient,$other]) {
            $kind = $reassigned && $visit->wasChanged($key) && $status === 'scheduled' ? 'booked' : $event;
            $previous = $kind === 'rescheduled' ? $old['starts_at'] : null;
            static::create(['user_id' => $recipient->id, 'event' => $kind, 'counterpart' => $other->name,
                'clinic' => $clinic, 'starts_at' => $visit->starts_at, 'previous_at' => $previous]);
        }
    }
}
