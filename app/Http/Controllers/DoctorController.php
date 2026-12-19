<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Services\DoctorSchedule;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $doctors = Doctor::forDirectory()->get();

        return Inertia::render('doctors/index', [
            'doctors' => $doctors,
            'earliestSlots' => DoctorSchedule::earliestForDirectory($doctors, today()->addDay()),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function show($id)
    {
        $doctor = Doctor::forDirectory()->findOrFail($id);

        return Inertia::render('doctors/show', [
            'doctor' => $doctor,

        ]);
    }
}
