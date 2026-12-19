<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ClinicalController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\DoctorApplicationController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorPhotoController;
use App\Http\Controllers\DoctorScheduleController;
use App\Http\Controllers\Marketing;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Security;
use App\Http\Controllers\VisitAlertController;
use Illuminate\Support\Facades\Route;

// Public routes (accessible to everyone)
Route::get('/', Marketing\ShowIndexController::class)->name('index');

// Guest routes (only for non-authenticated users)
Route::middleware('guest')->group(function () {
    Route::inertia('/login', 'auth/account', ['register' => false])->name('login');
    Route::inertia('/register', 'auth/account', ['register' => true])->name('register');
    Route::post('/register', [Security\RegisteredUserController::class, 'store'])->name('register.store');
    Route::post('/login', [Security\AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

// Auth routes (only for authenticated users)
Route::middleware('auth')->group(function () {
    Route::prefix('desk')->where(['clinic' => '[0-9]+', 'id' => '[0-9]+', 'member' => '[0-9]+'])->controller(DeskController::class)->group(function () {
        Route::get('/', 'index')->name('desk.index');
        Route::get('/{clinic}', 'index')->name('desk.branch');
        Route::get('/{clinic}/slots', 'slots');
        Route::get('/{clinic}/book/{id?}', 'booking')->name('desk.booking');
        Route::post('/{clinic}/book', 'book')->middleware('throttle:30,1');
        Route::put('/{clinic}/book/{id}', 'book');
        Route::patch('/{clinic}/visits/{id}', 'change');
        Route::put('/{clinic}/settings', 'settings');
        Route::post('/{clinic}/team', 'assign')->middleware('throttle:15,1');
        Route::patch('/{clinic}/team/{member}', 'suspend');
    });

    Route::get('/verification', [DoctorApplicationController::class, 'show'])->name('verification.show');
    Route::post('/verification', [DoctorApplicationController::class, 'store'])->middleware('throttle:10,1')->name('verification.store');
    Route::get('/admin/credentials/{application}/{index}', [DoctorApplicationController::class, 'download'])->whereNumber('index')->name('credentials.download');

    Route::get('/dashboard', [ClinicalController::class, 'dashboard'])->name('patient.dashboard');
    Route::get('/records', [ClinicalController::class, 'index']);
    Route::put('/appointments/{id}/consent', [ClinicalController::class, 'consent'])->whereNumber('id');
    Route::get('/doctor/records/{id}', [ClinicalController::class, 'show'])->whereNumber('id')->name('records.visit');
    Route::get('/doctor/records/{id}/shared', [ClinicalController::class, 'shared'])->whereNumber('id');
    Route::put('/doctor/records/{id}', [ClinicalController::class, 'save'])->whereNumber('id');

    // Appointments routes
    Route::get('/appointments/new', [AppointmentController::class, 'booking'])->name('appointments.new');
    Route::get('/appointments/{id}/reschedule', [AppointmentController::class, 'booking'])->whereNumber('id')->name('appointments.reschedule');
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');

    Route::patch('/appointments/{id}', [AppointmentController::class, 'reschedule'])->whereNumber('id');
    Route::delete('/appointments/{id}', [AppointmentController::class, 'cancel'])->whereNumber('id');
    Route::get('/notifications', [VisitAlertController::class, 'index']);
    Route::get('/notifications/unread', [VisitAlertController::class, 'unread']);
    Route::patch('/notifications/read/{id?}', [VisitAlertController::class, 'read'])->whereNumber('id');

    Route::get('/appointments/slots', [DoctorScheduleController::class, 'slots']);
    Route::put('/doctor/hours', [DoctorScheduleController::class, 'hours']);
    Route::post('/doctor/leaves', [DoctorScheduleController::class, 'leave']);
    Route::delete('/doctor/leaves/{id}', [DoctorScheduleController::class, 'remove'])->whereNumber('id');
    Route::patch('/doctor/visits/{id}', [DoctorScheduleController::class, 'visit'])->whereNumber('id');

    // Doctors routes
    Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('/doctors/{doctor}/photo', [DoctorPhotoController::class, 'show'])->whereNumber('doctor')->name('doctors.photo');
    Route::get('/doctors/{id}', [DoctorController::class, 'show'])->name('doctors.show');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/photo', [DoctorPhotoController::class, 'store'])->middleware('throttle:10,1')->name('profile.photo.store');
    Route::delete('/profile/photo', [DoctorPhotoController::class, 'destroy'])->name('profile.photo.destroy');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::delete('/logout', [Security\AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');
