<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    public function approved(): static
    {
        return $this->afterCreating(function (Doctor $doctor) {
            $doctor->applications()->make([
                'name' => $doctor->user->name,
                'speciality' => $doctor->speciality,
                'qualification' => $doctor->qualification,
            ])->forceFill(['status' => 'approved', 'legacy' => true])->save();
        });
    }

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => Role::DOCTOR]),
            'speciality' => fake()->randomElement($this->getDoctorSpecialityOptions()),
            'qualification' => fake()->text(600),
        ];
    }

    public function getDoctorSpecialityOptions(): array
    {
        return [
            'cardiologist',
            'dermatologist',
            'orthopedic Surgeon',
            'neurologist',
            'gynecologist',
            'psychiatrist',
            'pediatrician',
            'oncologist',
            'ophthalmologist',
            'anesthesiologist',
        ];
    }
}
