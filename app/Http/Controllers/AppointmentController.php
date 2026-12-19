<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Doctor;
use App\Services\DoctorSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $doctor = $user->role === Role::DOCTOR;
        $profile = $doctor ? $user->doctor : $user->patient;
        abort_unless($profile, 403);

        if ($doctor && ! $profile->isApproved()) {
            return to_route('verification.show');
        }

        if ($doctor) {
            $practices = $profile->practices()->with(['clinic', 'workingHours'])->get();

            return Inertia::render('appointments/doctor', [
                'schedules' => $practices->isEmpty() ? [DoctorSchedule::settings($profile, null)] : $practices->map(fn ($p) => DoctorSchedule::settings($profile, $p)),
                'leaves' => $profile->leaves()->where('ends_at', '>', now())->orderBy('starts_at')->get()->map(fn ($l) => ['id' => $l->id, 'from' => $l->starts_at->toDateString(), 'until' => $l->ends_at->subDay()->toDateString()]),
                'today' => today()->toDateString(),
                'visits' => $profile->appointments()->withExists('clinicalRecord')->with(['patient.user:id,name', 'clinic:id,name'])->orderBy('starts_at')->get()->map(fn ($v) => [
                    'arrived' => (bool) $v->checked_in_at, 'documented' => $v->clinical_record_exists, 'id' => $v->id, 'patient' => $v->patient->user->name, 'clinic' => $v->clinic?->name, 'status' => $v->status->value,
                    'date' => $v->starts_at->toDateString(), 'time' => $v->starts_at->format('H:i'), 'end' => ($v->finishes_at ?? $v->starts_at->addMinutes(30))->format('H:i'), 'start' => $v->starts_at->timestamp,
                ]),
            ]);
        }

        return Inertia::render('appointments/index', [
            'appointments' => $profile->appointments()
                ->with('doctor.user:id,name')
                ->with('clinic:id,name,city,address')
                ->orderBy('starts_at')->get(),
            'available_doctors' => Doctor::forDirectory()->get(),
            'is_doctor' => false,
        ]);
    }

    public function booking(Request $request, ?int $id = null)
    {
        $user = $request->user();
        abort_unless($user->role === Role::PATIENT && $user->patient, 403);
        $visit = $id ? $user->patient->appointments()->where('status', 'scheduled')->where('starts_at', '>', now())->findOrFail($id) : null;
        $doctorId = $visit?->doctor_id ?? $request->integer('doctor');

        return Inertia::render('appointments/booking', [
            'doctor' => $doctorId ? Doctor::forDirectory()->findOrFail($doctorId) : null,
            'available_doctors' => $doctorId ? [] : Doctor::forDirectory()->get(),
            'visit' => $visit?->only('id', 'starts_at', 'clinic_id'),
            'minimum' => today()->addDay()->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === Role::PATIENT && $user->patient, 403);
        $data = $request->validate([
            'clinic_id' => 'nullable|integer',
            'doctor_id' => 'required|integer|exists:doctors,id',
            'date' => 'required|date_format:Y-m-d|after:today',
            'time' => 'required|date_format:H:i',
        ]);
        DB::transaction(function () use ($user, $data) {
            $user->patient->appointments()->create([
                'clinic_id' => $data['clinic_id'] ?? null,
                'doctor_id' => $data['doctor_id'],
                'starts_at' => $data['date'].' '.$data['time'],
                'status' => AppointmentStatus::SCHEDULED,
            ]);
        }, 3);

        return to_route('appointments.index')->with('success', 'booked');
    }

    private function change(Request $request, int $id, bool $cancel)
    {
        $user = $request->user();
        abort_unless($user->role === Role::PATIENT && $user->patient, 403);
        $data = $request->validate(['expected' => 'required|integer'] + ($cancel ? [] : [
            'clinic_id' => 'nullable|integer', 'date' => 'required|date_format:Y-m-d|after:today', 'time' => 'required|date_format:H:i',
        ]));
        $visits = $user->patient->appointments();
        $doctorId = (clone $visits)->findOrFail($id)->doctor_id;
        DB::transaction(function () use ($visits, $id, $data, $cancel, $doctorId) {
            Doctor::lockForUpdate()->findOrFail($doctorId);
            $visit = $visits->where('doctor_id', $doctorId)->lockForUpdate()->findOrFail($id);
            if ($visit->status !== AppointmentStatus::SCHEDULED || ! $visit->starts_at->isFuture() || $visit->starts_at->timestamp !== (int) $data['expected']) {
                throw ValidationException::withMessages(['expected' => 'Visit changed. Refresh and try again.']);
            }
            if ($cancel) {
                $visit->update(['status' => AppointmentStatus::CANCELLED]);

                return;
            }
            $visit->fill(['clinic_id' => $data['clinic_id'] ?? null, 'starts_at' => $data['date'].' '.$data['time']]);
            if (! $visit->isDirty(['starts_at', 'clinic_id'])) {
                throw ValidationException::withMessages(['time' => 'Choose a different time.']);
            }
            $visit->save();
        }, 3);

        return to_route('appointments.index')->with('success', $cancel ? 'cancelled' : 'rescheduled');
    }

    public function reschedule(Request $request, int $id)
    {
        return $this->change($request, $id, false);
    }

    public function cancel(Request $request, int $id)
    {
        return $this->change($request, $id, true);
    }
}
