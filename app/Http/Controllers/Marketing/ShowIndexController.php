<?php

namespace App\Http\Controllers\Marketing;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Services\DoctorSchedule;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class ShowIndexController extends Controller
{
    public function __invoke(Request $request)
    {
        $available = [];
        if ($request->user()?->role === Role::PATIENT) {
            $doctors = Doctor::forDirectory()->orderBy('id')->get();
            $slots = DoctorSchedule::earliestForDirectory($doctors, today()->addDay());
            $available = $doctors->filter(fn ($doctor) => isset($slots[$doctor->id]))
                ->sortBy(fn ($doctor) => $slots[$doctor->id]['date'].' '.$slots[$doctor->id]['time'])
                ->take(3)->values()->map(fn ($doctor) => [
                    'id' => $doctor->id,
                    'name' => $doctor->user->name,
                    'speciality' => $doctor->speciality,
                    'photo' => $doctor->profile_photo_url,
                    'slot' => $slots[$doctor->id],
                ]);
        }

        return Inertia::render('marketing/index', ['availableDoctors' => $available])
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }
}
