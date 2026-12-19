<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Doctor;
use App\Services\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorScheduleController extends Controller
{
    private function owner(Request $request): Doctor
    {
        abort_unless($request->user()->role === Role::DOCTOR, 403);

        return Doctor::approved()->where('user_id', $request->user()->id)->lockForUpdate()->firstOrFail();
    }

    public function slots(Request $request)
    {
        abort_unless($request->user()->role === Role::PATIENT, 403);
        $data = $request->validate(['doctor_id' => 'required|integer', 'visit_id' => 'nullable|integer', 'clinic_id' => 'nullable|integer', 'date' => 'required|date_format:Y-m-d|after:today']);
        $doctor = Doctor::approved()->findOrFail($data['doctor_id']);

        $visit = isset($data['visit_id']) ? $request->user()->patient->appointments()->where('doctor_id', $doctor->id)->where('status', 'scheduled')->where('starts_at', '>', now())->findOrFail($data['visit_id']) : null;
        $result = DoctorSchedule::available($doctor, $data['clinic_id'] ?? null, Carbon::parse($data['date']), $visit?->id);
        if ($visit && $visit->clinic_id == ($data['clinic_id'] ?? null) && $visit->starts_at->toDateString() === $data['date']) {
            $result['slots'] = array_values(array_diff($result['slots'], [$visit->starts_at->format('H:i')]));
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function hours(Request $request)
    {
        DB::transaction(function () use ($request) {
            $doctor = $this->owner($request);
            $data = $request->validate([
                'clinic_id' => 'nullable|integer', 'duration' => 'required|integer|between:1,1440',
                'hours' => 'present|array|max:70', 'hours.*' => 'array:opens_at,closes_at,iso_weekday',
                'hours.*.iso_weekday' => 'required|integer|between:1,7',
                'hours.*.opens_at' => 'required|date_format:H:i',
                'hours.*.closes_at' => 'required|date_format:H:i',
            ]);
            $hours = collect($data['hours'])->sortBy('opens_at')->values();
            $last = [];
            foreach ($hours as $shift) {
                $day = $shift['iso_weekday'];
                $minutes = Carbon::parse('2000-01-01 '.$shift['opens_at'])->diffInMinutes(Carbon::parse('2000-01-01 '.$shift['closes_at']), false);
                if ($minutes < $data['duration'] || ($last[$day] ?? '') > $shift['opens_at']) {
                    throw ValidationException::withMessages(['hours' => 'invalid_hours']);
                }
                $last[$day] = $shift['closes_at'];
            }
            if (isset($data['clinic_id'])) {
                $practice = $doctor->practices()->where('clinic_id', $data['clinic_id'])->lockForUpdate()->firstOrFail();
                $practice->forceFill(['duration_minutes' => $data['duration'], 'hours_defined' => true])->save();
                $practice->workingHours()->delete();
                $practice->workingHours()->createMany($hours->all());
            } else {
                abort_if($doctor->practices()->exists(), 403);
                $doctor->forceFill(['direct_hours' => $hours->all(), 'direct_minutes' => $data['duration']])->save();
            }
        }, 3);

        return back()->with('success', 'hours');
    }

    public function leave(Request $request)
    {
        DB::transaction(function () use ($request) {
            $doctor = $this->owner($request);
            $data = $request->validate(['from' => 'required|date_format:Y-m-d|after_or_equal:today', 'until' => 'required|date_format:Y-m-d|after_or_equal:from']);
            $from = Carbon::parse($data['from']);
            $end = Carbon::parse($data['until'])->addDay();
            if (DoctorSchedule::busy($doctor, $from->copy()->max(now()), $end)->isNotEmpty()) {
                throw ValidationException::withMessages(['from' => 'booked']);
            }
            if ($doctor->leaves()->where('starts_at', '<', $end)->where('ends_at', '>', $from)->exists()) {
                throw ValidationException::withMessages(['from' => 'overlap']);
            }
            $doctor->leaves()->create(['starts_at' => $from, 'ends_at' => $end]);
        }, 3);

        return back()->with('success', 'leave');
    }

    public function remove(Request $request, int $id)
    {
        DB::transaction(fn () => $this->owner($request)->leaves()->where('ends_at', '>', now())->findOrFail($id)->delete(), 3);

        return back()->with('success', 'removed');
    }

    public function visit(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $visit = $this->owner($request)->appointments()->lockForUpdate()->findOrFail($id);
            $status = $request->validate(['status' => 'required|in:completed,cancelled'])['status'];
            if ($visit->status->value !== 'scheduled' || ($status === 'completed' && $visit->starts_at->isFuture())) {
                throw ValidationException::withMessages(['status' => 'invalid_status']);
            }
            $visit->update(['status' => $status]);
        }, 3);

        return back()->with('success', 'visit');
    }
}
