<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\VisitAlert;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => ['user' => $request->user()?->only('id', 'name', 'email', 'role')],
            'unread_count' => fn () => $request->user() ? VisitAlert::where('user_id', $request->user()->id)->whereNull('read_at')->count() : 0,
            'doctor_approved' => $request->user()?->role === Role::DOCTOR && $request->user()->doctor?->isApproved(),
            'security' => ['current_route' => $request->route()?->getName()],
            'flash' => ['success' => $request->session()->get('success')],
        ];
    }
}
