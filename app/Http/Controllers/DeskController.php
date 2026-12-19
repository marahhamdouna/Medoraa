<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Clinic;
use App\Models\ClinicMembership;
use App\Models\Doctor;
use App\Models\User;
use App\Services\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class DeskController extends Controller
{
    private function assignments(Request $request)
    {
        abort_unless($request->user()->role === Role::STAFF, 403);

        return ClinicMembership::where('user_id', $request->user()->id)->where('is_active', true);
    }

    private function branch(Request $request, int $id, bool $manager = false): Clinic
    {
        $member = $this->assignments($request)->where('clinic_id', $id)
            ->when(! $request->isMethod('get'), fn ($q) => $q->lockForUpdate())->firstOrFail();
        abort_if($manager && $member->role !== 'manager', 403);

        return $member->clinic;
    }

    private function audit(Request $request, int $clinic, string $action, ?int $visit = null, ?int $staff = null): void
    {
        DB::table('clinic_events')->insert(['clinic_id' => $clinic, 'user_id' => $request->user()->id,
            'action' => $action, 'appointment_id' => $visit, 'staff_id' => $staff, 'created_at' => now()]);
    }

    public function index(Request $request, ?int $clinic = null)
    {
        $members = $this->assignments($request)->with('clinic.organization')->orderBy('clinic_id')->get();
        $member = $clinic === null ? $members->first() : $members->firstWhere('clinic_id', $clinic);
        abort_if($clinic !== null && ! $member, 404);
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? today()->toDateString();
        $branch = $member?->clinic;
        $manager = $member?->role === 'manager';
        Inertia::encryptHistory();

        return Inertia::render('desk/index', [
            'branches' => $members->map(fn ($m) => ['id' => $m->clinic_id, 'name' => $m->clinic->organization->name.' · '.$m->clinic->name]),
            'branch' => $branch?->only(['id', 'name', 'phone', 'city', 'address', 'is_active']),
            'manager' => $manager, 'today' => today()->toDateString(), 'date' => $date,
            'doctors' => $branch ? $this->doctors($branch) : [],
            'visits' => $branch ? $branch->appointments()->whereDate('starts_at', $date)->orderBy('starts_at')
                ->with(['doctor.user:id,name', 'patient:id,user_id', 'patient.user:id,name'])->get()->map(fn ($v) => [
                    'id' => $v->id, 'patient' => $v->patient->user->name, 'doctor' => $v->doctor->user->name, 'doctor_id' => $v->doctor_id,
                    'time' => $v->starts_at->format('H:i'), 'expected' => $v->starts_at->timestamp, 'status' => $v->status->value,
                    'arrived' => (bool) $v->checked_in_at,
                ]) : [],
            'team' => $manager ? $branch->memberships()->with('user:id,name,email')->get()->map(fn ($m) => [
                'id' => $m->id, 'name' => $m->user->name, 'email' => $m->user->email, 'role' => $m->role, 'active' => $m->is_active,
            ]) : [],
            'events' => $manager ? DB::table('clinic_events as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')
                ->leftJoin('users as target', 'target.id', '=', 'e.staff_id')
                ->where('e.clinic_id', $branch->id)->latest('e.id')->limit(30)
                ->get(['e.id', 'u.name', 'target.name as target', 'e.action', 'e.appointment_id', 'e.created_at']) : [],
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    private function doctors(Clinic $branch)
    {
        return $branch->doctors()->approved()->wherePivot('is_active', true)->with('user:id,name')->get()
            ->map(fn ($doctor) => ['id' => $doctor->id, 'name' => $doctor->user->name, 'speciality' => $doctor->speciality]);
    }

    public function booking(Request $request, int $clinic, ?int $id = null)
    {
        $branch = $this->branch($request, $clinic);
        abort_unless($branch->is_active, 404);
        $doctors = $this->doctors($branch);
        $visit = $id ? $branch->appointments()->whereIn('doctor_id', $doctors->pluck('id'))
            ->where('status', 'scheduled')->whereNull('checked_in_at')->where('starts_at', '>', now())->findOrFail($id) : null;
        $today = today()->toDateString();
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date']
            ?? $visit?->starts_at->toDateString() ?? $today;

        Inertia::encryptHistory();

        return Inertia::render('desk/booking', [
            'branch' => $branch->only('id', 'name'),
            'date' => $date, 'today' => $today, 'doctors' => $doctors,
            'selected' => $request->integer('doctor'),
            'visit' => $visit ? [
                'id' => $visit->id, 'doctor_id' => $visit->doctor_id,
                'patient' => $visit->patient->user->name, 'time' => $visit->starts_at->format('H:i'),
                'date' => $visit->starts_at->toDateString(), 'expected' => $visit->starts_at->timestamp,
            ] : null,
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function settings(Request $request, int $clinic)
    {
        DB::transaction(function () use ($request, $clinic) {
            $branch = $this->branch($request, $clinic, true);
            $branch->update($request->validate(['name' => 'required|string|max:255', 'city' => 'nullable|string|max:255',
                'address' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:32']));
            $this->audit($request, $clinic, 'settings');
        }, 3);

        return back();
    }

    public function assign(Request $request, int $clinic)
    {
        DB::transaction(function () use ($request, $clinic) {
            $branch = $this->branch($request, $clinic, true);
            $email = $request->validate(['email' => 'required|email|max:255'])['email'];
            $staff = User::where('role', Role::STAFF)->where('email', $email)->lockForUpdate()->first();
            if (! $staff || $branch->memberships()->where('user_id', $staff->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'unavailable']);
            }
            $branch->memberships()->create(['role' => 'reception', 'user_id' => $staff->id]);
            $this->audit($request, $clinic, 'assign', null, $staff->id);
        }, 3);

        return back();
    }

    public function suspend(Request $request, int $clinic, int $member)
    {
        DB::transaction(function () use ($request, $clinic, $member) {
            $target = $this->branch($request, $clinic, true)->memberships()->where('role', 'reception')->where('is_active', true)->lockForUpdate()->findOrFail($member);
            $target->update(['is_active' => false]);
            $this->audit($request, $clinic, 'suspend', null, $target->user_id);
        }, 3);

        return back();
    }

    public function slots(Request $request, int $clinic)
    {
        $branch = $this->branch($request, $clinic);
        $data = $request->validate(['doctor_id' => 'required|integer', 'date' => 'required|date_format:Y-m-d|after_or_equal:today', 'visit_id' => 'nullable|integer']);
        $doctor = $branch->doctors()->approved()->wherePivot('is_active', true)->findOrFail($data['doctor_id']);
        $visit = isset($data['visit_id']) ? $branch->appointments()->where('doctor_id', $doctor->id)->where('status', 'scheduled')
            ->whereNull('checked_in_at')->where('starts_at', '>', now())->findOrFail($data['visit_id']) : null;
        $result = DoctorSchedule::available($doctor, $clinic, Carbon::parse($data['date']), $visit?->id);
        if ($visit && $visit->starts_at->toDateString() === $data['date']) {
            $result['slots'] = array_values(array_diff($result['slots'], [$visit->starts_at->format('H:i')]));
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function book(Request $request, int $clinic, ?int $id = null)
    {
        $date = DB::transaction(function () use ($request, $clinic, $id) {
            $branch = $this->branch($request, $clinic);
            $data = $request->validate(['doctor_id' => 'required|integer', 'date' => 'required|date_format:Y-m-d|after_or_equal:today',
                'time' => 'required|date_format:H:i', ...($id ? ['expected' => 'required|integer'] : ['email' => 'required|email|max:255'])]);
            $doctor = Doctor::approved()->whereHas('practices', fn ($q) => $q->where('clinic_id', $clinic)->where('is_active', true))
                ->lockForUpdate()->findOrFail($data['doctor_id']);
            $time = Carbon::parse($data['date'].' '.$data['time']);
            if (! $time->isFuture()) {
                throw ValidationException::withMessages(['time' => 'unavailable']);
            }
            if ($id) {
                $visit = $branch->appointments()->where('doctor_id', $doctor->id)->lockForUpdate()->findOrFail($id);
                $this->check($visit, $data['expected']);
                if (! $visit->starts_at->isFuture() || $visit->starts_at->eq($time)) {
                    throw ValidationException::withMessages(['time' => 'unavailable']);
                }
                $visit->update(['starts_at' => $time]);
            } else {
                $patient = User::where('role', Role::PATIENT)->where('email', $data['email'])->first()?->patient;
                if (! $patient) {
                    throw ValidationException::withMessages(['email' => 'unknown']);
                }
                $visit = $branch->appointments()->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'status' => 'scheduled', 'starts_at' => $time]);
            }
            $this->audit($request, $clinic, $id ? 'move' : 'book', $visit->id);

            return $data['date'];
        }, 3);

        return to_route('desk.branch', ['clinic' => $clinic, 'date' => $date])
            ->with('success', $id ? 'desk-rescheduled' : 'desk-booked');
    }

    private function check($visit, int $expected): void
    {
        if ($visit->status->value !== 'scheduled' || $visit->checked_in_at || $visit->starts_at->timestamp !== $expected) {
            throw ValidationException::withMessages(['expected' => 'changed']);
        }
    }

    public function change(Request $request, int $clinic, int $id)
    {
        DB::transaction(function () use ($request, $clinic, $id) {
            $branch = $this->branch($request, $clinic);
            $data = $request->validate(['action' => 'required|in:arrive,cancel', 'expected' => 'required|integer']);
            $doctorId = $branch->appointments()->findOrFail($id)->doctor_id;
            Doctor::lockForUpdate()->findOrFail($doctorId);
            $visit = $branch->appointments()->where('doctor_id', $doctorId)->lockForUpdate()->findOrFail($id);
            $this->check($visit, $data['expected']);
            if ($data['action'] === 'arrive') {
                if (! $visit->starts_at->isToday()) {
                    throw ValidationException::withMessages(['expected' => 'date']);
                }
                $visit->checked_in_at = now();
                $visit->save();
            } else {
                if (! $visit->starts_at->isFuture()) {
                    throw ValidationException::withMessages(['expected' => 'past']);
                }
                $visit->update(['status' => 'cancelled']);
            }
            $this->audit($request, $clinic, $data['action'], $id);
        }, 3);

        return back();
    }
}
