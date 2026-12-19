<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegisteredUserController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:120',
            'last_name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:72',
            'role' => 'required|in:patient,doctor',
            'gender' => 'required|in:male,female',
            'speciality' => 'required_if:role,doctor|nullable|string|max:255',
            'qualification' => 'required_if:role,doctor|nullable|string|max:5000',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['first_name'].' '.$data['last_name'],
                ...array_intersect_key($data, array_flip(['email', 'password', 'role', 'gender'])),
            ]);
            if ($data['role'] === 'doctor') {
                $user->doctor()->create(['speciality' => $data['speciality'], 'qualification' => $data['qualification']]);
            } else {
                $user->patient()->create();
            }

            return $user;
        });

        auth()->login($user);

        return $data['role'] === 'doctor' ? to_route('verification.show') : to_route('doctors.index', $request->filled('q') ? ['q' => $request->string('q')->limit(160, '')->toString()] : []);
    }
}
