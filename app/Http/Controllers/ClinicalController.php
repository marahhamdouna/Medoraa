<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\VisitAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ClinicalController extends Controller
{
    private function logEvent(Request $request, int $patient, string $action, ?int $visit = null): void
    {
        DB::table('clinical_events')->insert([
            'patient_id' => $patient, 'user_id' => $request->user()->id, 'action' => $action,
            'appointment_id' => $visit, 'created_at' => now(),
        ]);
    }

    private function patient(Request $request): Patient
    {
        abort_unless($request->user()->role === Role::PATIENT && $request->user()->patient, 403);

        return $request->user()->patient;
    }

    private function visit(Request $request, int $id, bool $lock = false): Appointment
    {
        abort_unless($request->user()->role === Role::DOCTOR, 403);
        $doctor = Doctor::approved()->where('user_id', $request->user()->id)->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();

        return $doctor->appointments()->whereIn('status', ['scheduled', 'completed'])->where('starts_at', '<=', now())
            ->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    private function published(int $patient, ?int $doctor = null, ?int $except = null)
    {
        return ClinicalRecord::where('patient_id', $patient)->whereNotNull('published_at')
            ->when($doctor, fn ($q) => $q->where('doctor_id', $doctor))
            ->when($except, fn ($q) => $q->where('appointment_id', '!=', $except))
            ->latest('published_at')->latest('id')->get()
            ->map(fn ($r) => ['id' => $r->id, 'published' => $r->published_at, 'content' => $r->content]);
    }

    private function page(Request $request, string $component, array $data)
    {
        Inertia::encryptHistory();

        return Inertia::render($component, $data)->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function dashboard(Request $request)
    {
        $patient = $this->patient($request);
        $next = $patient->appointments()->where('status', 'scheduled')->where('starts_at', '>', now())
            ->with(['doctor.user:id,name', 'clinic:id,name,city,address'])->orderBy('starts_at')->first();
        $last = ClinicalRecord::where('patient_id', $patient->id)->whereNotNull('published_at')
            ->latest('published_at')->latest('id')->first();

        return $this->page($request, 'patients/index', [
            'nextVisit' => $next ? [
                'doctor' => $next->doctor->user->name,
                'speciality' => $next->doctor->speciality,
                'starts_at' => $next->starts_at,
                'clinic' => $next->clinic?->only('name', 'city', 'address'),
            ] : null,
            'lastReport' => $last ? [
                'id' => $last->id,
                'doctor' => $last->content['doctor'],
                'date' => $last->content['date'],
            ] : null,
            'updates' => VisitAlert::where('user_id', $request->user()->id)
                ->latest('created_at')->latest('id')->limit(3)->get(['id', 'counterpart', 'event', 'starts_at', 'read_at']),
        ]);
    }

    public function index(Request $request)
    {
        $patient = $this->patient($request);
        $this->logEvent($request, $patient->id, 'patient_view');

        return $this->page($request, 'records/index', [
            'profile' => $patient->only(['medical_history', 'allergies', 'current_medications']),
            'records' => $this->published($patient->id),
            'accesses' => DB::table('clinical_events as e')->leftJoin('users as u', 'u.id', '=', 'e.user_id')
                ->where('e.patient_id', $patient->id)->where('e.action', 'shared_view')->latest('e.id')->limit(20)
                ->get(['e.id', 'e.created_at', 'u.name', 'e.appointment_id']),
        ]);
    }

    public function consent(Request $request, int $id)
    {
        $patient = $this->patient($request);
        $data = $request->validate(['share' => 'required|boolean', 'doctor_id' => 'required|integer', 'expected' => 'required|integer']);
        DB::transaction(function () use ($patient, $request, $id, $data) {
            $visit = $patient->appointments()->lockForUpdate()->findOrFail($id);
            if ($visit->status !== AppointmentStatus::SCHEDULED || $visit->starts_at->copy()->addHours(24)->isPast()
                || $visit->doctor_id != (int) $data['doctor_id'] || $visit->starts_at->timestamp !== (int) $data['expected']) {
                throw ValidationException::withMessages(['share' => 'Visit changed or expired.']);
            }
            $visit->shared_at = $data['share'] ? now() : null;
            $visit->save();
            $this->logEvent($request, $patient->id, $data['share'] ? 'grant' : 'revoke', $id);
        }, 3);

        return back();
    }

    public function show(Request $request, int $id)
    {
        $visit = $this->visit($request, $id);
        $record = $visit->clinicalRecord;
        $this->logEvent($request, $visit->patient_id, 'visit_view', $id);

        return $this->page($request, 'records/visit', [
            'visit' => ['id' => $id, 'patient' => $visit->patient->user->name, 'date' => $visit->starts_at,
                'clinic' => $visit->clinic?->name, 'patient_id' => $visit->patient_id],
            'record' => $record ? ['id' => $record->id, 'content' => $record->content, 'revision' => $record->revision, 'published' => $record->published_at] : null,
            'prior' => $this->published($visit->patient_id, $visit->doctor_id, $id),
        ]);
    }

    public function shared(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $visit = $this->visit($request, $id, true);
            abort_unless($visit->patient_id === $request->integer('patient_id') && $visit->shared_at && $visit->status === AppointmentStatus::SCHEDULED
                && $visit->starts_at->copy()->addHours(24)->isFuture(), 403);
            $this->logEvent($request, $visit->patient_id, 'shared_view', $id);

            return response()->json([
                'profile' => $visit->patient->only(['medical_history', 'allergies', 'current_medications']),
                'records' => $this->published($visit->patient_id),
                'expires' => $visit->starts_at->copy()->addHours(24)->timestamp,
            ])->header('Cache-Control', 'private, no-store');
        }, 3);
    }

    public function save(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $visit = $this->visit($request, $id, true);
            $record = $visit->clinicalRecord()->lockForUpdate()->first();
            $data = $request->validate([
                'patient_id' => 'required|integer', 'expected' => 'required|integer', 'revision' => 'required|integer|min:0',
                'publish' => 'required|boolean', 'diagnosis' => 'required|string|max:3000', 'notes' => 'nullable|string|max:6000',
                'medicines' => 'present|array|max:20', 'medicines.*' => 'array:name,dose,frequency,duration,instructions',
                'medicines.*.name' => 'required|string|max:180', 'medicines.*.dose' => 'required|string|max:160',
                'medicines.*.frequency' => 'required|string|max:160', 'medicines.*.duration' => 'required|string|max:160',
                'medicines.*.instructions' => 'nullable|string|max:500',
            ]);
            if ($record?->published_at || ($record?->revision ?? 0) !== (int) $data['revision'] ||
                $visit->patient_id !== (int) $data['patient_id'] || $visit->starts_at->timestamp !== (int) $data['expected']) {
                throw ValidationException::withMessages(['revision' => 'Visit changed.']);
            }
            $publish = $data['publish'];
            if ($publish && $visit->status === AppointmentStatus::SCHEDULED) {
                $visit->update(['status' => AppointmentStatus::COMPLETED]);
            } elseif ($publish) {
                VisitAlert::create(['user_id' => $visit->patient->user_id, 'event' => 'record', 'counterpart' => $visit->doctor->user->name,
                    'starts_at' => $visit->starts_at, 'clinic' => $visit->clinic?->name]);
            }
            $record ??= new ClinicalRecord(['appointment_id' => $id, 'patient_id' => $visit->patient_id, 'doctor_id' => $visit->doctor_id]);
            $record->content = [
                'doctor' => $visit->doctor->user->name, 'patient' => $visit->patient->user->name, 'clinic' => $visit->clinic?->name,
                'date' => $visit->starts_at->toISOString(), 'diagnosis' => $data['diagnosis'], 'notes' => $data['notes'] ?? null,
                'medicines' => array_values($data['medicines']),
            ];
            $record->revision = (int) $data['revision'] + 1;
            $record->published_at = $publish ? now() : null;
            $record->save();
            $this->logEvent($request,$visit->patient_id,$publish ? 'publish' : 'draft',$id);
        }, 3);

        return to_route('records.visit',['id' => $id]);
    }
}
