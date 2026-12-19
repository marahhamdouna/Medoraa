<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class DoctorPhotoController extends Controller
{
    public function show(Request $request, Doctor $doctor)
    {
        $owner = $request->user()->role === Role::DOCTOR && (int) $doctor->user_id === (int) $request->user()->id;
        abort_unless($owner || $doctor->isApproved(), 404);

        $path = $doctor->profile_photo_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->role === Role::DOCTOR, 403);

        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=128,min_height=128,max_width=1024,max_height=1024'],
        ]);
        $disk = Storage::disk('local');
        $path = $disk->putFile('private/doctor-photos', $data['photo']);
        if (! $path) {
            throw ValidationException::withMessages(['photo' => 'storage_failed']);
        }

        try {
            $previous = $this->replace($request, $path);
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }

        if ($previous) {
            $disk->delete($previous);
        }

        return back();
    }

    public function destroy(Request $request)
    {
        abort_unless($request->user()->role === Role::DOCTOR, 403);

        $previous = $this->replace($request, null);
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return back();
    }

    private function replace(Request $request, ?string $path): ?string
    {
        return DB::transaction(function () use ($request, $path) {
            $doctor = $request->user()->doctor()->lockForUpdate()->firstOrFail();
            $previous = $doctor->profile_photo_path;
            $doctor->forceFill(['profile_photo_path' => $path])->save();

            return $previous;
        }, 3);
    }
}
