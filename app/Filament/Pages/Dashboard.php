<?php

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Filament\Resources\AppointmentResource;
use App\Filament\Resources\DoctorApplicationResource;
use App\Filament\Resources\UserResource;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorApplication;
use App\Models\Patient;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected string $view = 'admin.dashboard';

    protected function getViewData(): array
    {
        $now = now();
        $upcoming = Appointment::query()
            ->where('status', AppointmentStatus::SCHEDULED)
            ->where('starts_at', '>=', $now)
            ->with(['patient:id,user_id', 'patient.user:id,name', 'doctor:id,user_id', 'doctor.user:id,name'])->withExists('clinicalRecord')
            ->orderBy('starts_at')->limit(5)->get();

        $counts = Appointment::query()->selectRaw('status, count(*) as total')
            ->groupBy('status')->toBase()->pluck('total', 'status');

        return [
            'today' => $now->translatedFormat(app()->isLocale('ar') ? 'l، j F Y' : 'l, j F Y'),
            'upcoming' => $upcoming,
            'counts' => $counts,
            'total' => $counts->sum(),
            'metrics' => [
                ['today', Appointment::whereDate('starts_at', $now)->where('status', '!=', 'cancelled')->count(), 'calendar-days'],
                ['approved_doctors', Doctor::approved()->count(), 'identification'],
                ['patients', Patient::count(), 'users'],
                ['open_clinics', Clinic::where('is_active', true)->count(), 'building-office-2'],
            ],
            'pending' => DoctorApplication::where('status', 'pending')->count(),
            'applications' => DoctorApplicationResource::getUrl(),
            'pendingUrl' => DoctorApplicationResource::getUrl(parameters: ['filters' => ['status' => ['value' => 'pending']]]),
            'appointments' => AppointmentResource::getUrl(),
            'create' => AppointmentResource::getUrl('create'),
            'newUser' => UserResource::getUrl('create'),
        ];
    }
}
