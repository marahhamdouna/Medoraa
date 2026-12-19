<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => Role::PATIENT]),
            'medical_history' => fake()->text(600),
        ];
    }
}
