<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Doctor;
use App\Models\DoctorApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

class DoctorApplicationController extends Controller
{
    private function doctor(Request $request): Doctor
    {
        abort_unless($request->user()->role === Role::DOCTOR && $request->user()->doctor, 403);

        return $request->user()->doctor;
    }

    public function show(Request $request)
    {
        $doctor = $this->doctor($request);
        $application = $doctor->load('latestApplication')->latestApplication;

        return Inertia::render('verification/index', [
            'application' => [
                'status' => $application?->status ?? 'draft',
                'legacy' => (bool) $application?->legacy,
                'reason' => $application?->reason,
                'submitted' => $application?->created_at?->toDateString(),
                'name' => $doctor->user->name,
                'speciality' => $doctor->speciality,
                'qualification' => $doctor->qualification,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $doctor = $this->doctor($request);
        $file = 'required|file|mimes:pdf,jpg,jpeg,png|extensions:pdf,jpg,jpeg,png|max:2048';
        $request->validate([
            'license' => $file,
            'certificates' => 'required|array|min:1|max:2',
            'certificates.*' => $file,
        ]);
        $disk = Storage::disk('credentials');
        $paths = [];
        try {
            DB::transaction(function () use ($doctor, $request, $disk, &$paths) {
                $doctor = Doctor::lockForUpdate()->findOrFail($doctor->id);
                if (in_array($doctor->latestApplication?->status, ['pending', 'approved'], true)) {
                    throw ValidationException::withMessages(['status' => 'Application already submitted.']);
                }
                if (blank($doctor->qualification) || blank($doctor->speciality)) {
                    throw ValidationException::withMessages(['profile' => 'Complete your profile first.']);
                }
                $documents = [];
                foreach ([$request->file('license'), ...array_values($request->file('certificates'))] as $upload) {
                    $path = Str::uuid().'.enc';
                    $paths[] = $path;
                    $disk->put($path, Crypt::encryptString($upload->get()));
                    $documents[] = ['path' => $path, 'extension' => $upload->extension()];
                }
                $doctor->applications()->create([
                    'name' => $doctor->user->name,
                    'speciality' => $doctor->speciality,
                    'qualification' => $doctor->qualification,
                    'documents' => $documents,
                ]);
            });
        } catch (Throwable $e) {
            if ($paths) {
                $disk->delete($paths);
            }
            throw $e;
        }

        return to_route('verification.show');
    }

    public function download(Request $request, DoctorApplication $application, int $index)
    {
        abort_unless($request->user()->role === Role::ADMIN, 403);
        $document = $application->documents[$index] ?? null;
        abort_unless($document, 404);
        $bytes = Crypt::decryptString(Storage::disk('credentials')->get($document['path']));
        $name = ($index === 0 ? 'license' : 'certificate-'.$index).'.'.$document['extension'];

        return response()->streamDownload(static function () use ($bytes) {
            echo $bytes;
        }, $name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
