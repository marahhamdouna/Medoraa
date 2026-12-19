<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || User::exists()) {
            $this->command?->warn('Demo seeding requires an empty local or testing database.');

            return;
        }

        // Create admin user
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => Role::ADMIN,
        ]);

        // Create doctors
        User::factory(5)
            ->has(Doctor::factory()->approved())
            ->create([
                'role' => Role::DOCTOR,
            ]);

        // Create patients
        User::factory(10)
            ->has(Patient::factory())
            ->create([
                'role' => Role::PATIENT,
            ]);

        // Create appointments
        $doctors = Doctor::all();
        $patients = Patient::all();
        $offsets = collect(range(-80, 319))->shuffle();

        foreach ($patients as $patient) {
            $appointmentCount = rand(1, 3);
            for ($i = 0; $i < $appointmentCount; $i++) {
                $offset = $offsets->pop();
                $starts_at = today()->addDays((int) floor($offset / 16))->setTime(9, 0)->addMinutes((($offset + 80) % 16) * 30);
                $is_past = $starts_at < now();

                // If appointment is in the past, it's either completed or cancelled
                // If it's in the future, it's scheduled
                $status = $is_past
                    ? fake()->randomElement([AppointmentStatus::COMPLETED->value, AppointmentStatus::CANCELLED->value])
                    : AppointmentStatus::SCHEDULED->value;

                Appointment::create([
                    'doctor_id' => $doctors->random()->id,
                    'patient_id' => $patient->id,
                    'starts_at' => $starts_at,
                    'status' => $status,
                    'feedback' => $status === AppointmentStatus::COMPLETED->value ? fake()->text(200) : null,
                    'rating' => $status === AppointmentStatus::COMPLETED->value ? fake()->numberBetween(2, 5) : null,
                ]);
            }
        }
    }
}
