<?php

namespace App\Http\Controllers\Security;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthenticatedSessionController extends Controller
{
    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return match (Auth::user()->role) {
                Role::STAFF => to_route('desk.index'),
                Role::ADMIN => Inertia::location(url('/admin')),
                Role::DOCTOR => to_route(Auth::user()->doctor?->isApproved() ? 'appointments.index' : 'verification.show'),
                Role::PATIENT => $request->filled('q')
                    ? to_route('doctors.index', ['q' => $request->string('q')->limit(160, '')->toString()])
                    : to_route('patient.dashboard'),
            };
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Inertia::clearHistory();

        // Redirect to home page using standard redirect
        return redirect('/');
    }
}
