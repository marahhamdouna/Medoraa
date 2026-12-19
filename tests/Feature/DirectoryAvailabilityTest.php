<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Organization;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class DirectoryAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_finds_the_first_bookable_slot_across_branches(): void
    {
        $this->withoutVite();
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();
        $bookedPatient = Patient::factory()->create();
        $organization = Organization::create(['name' => 'Demo group']);
        $a = $organization->clinics()->create(['name' => 'A']);
        $b = $organization->clinics()->create(['name' => 'B']);
        $closed = $organization->clinics()->create(['name' => 'Closed']);
        $a->practices()->create(['doctor_id' => $doctor->id, 'duration_minutes' => 45]);
        $practice = $b->practices()->create(['doctor_id' => $doctor->id, 'duration_minutes' => 20]);
        $closed->practices()->create(['doctor_id' => $doctor->id]);

        $tomorrow = today()->addDay();
        $bookedPatient->appointments()->create([
            'doctor_id' => $doctor->id, 'clinic_id' => $a->id, 'status' => 'scheduled',
            'starts_at' => $tomorrow->copy()->setTime(9, 0),
        ]);
        $closed->update(['is_active' => false]);
        $practice->closures()->create([
            'starts_at' => $tomorrow->copy()->setTime(8, 0),
            'ends_at' => $tomorrow->copy()->setTime(9, 45),
        ]);

        $this->actingAs($patient->user)->get('/doctors')->assertInertia(fn ($page) => $page
            ->where('earliestSlots.'.$doctor->id, ['date' => $tomorrow->toDateString(), 'time' => '09:45', 'clinic_id' => $a->id])
            ->missing('doctors.0.appointments')->missing('doctors.0.practices'));

        $a->update(['is_active' => false]);
        $this->get('/doctors')->assertInertia(fn ($page) => $page
            ->where('earliestSlots.'.$doctor->id, ['date' => $tomorrow->toDateString(), 'time' => '10:00', 'clinic_id' => $b->id]));
        $this->getJson('/appointments/slots?'.http_build_query([
            'doctor_id' => $doctor->id, 'clinic_id' => $b->id, 'date' => $tomorrow->toDateString(),
        ]))->assertJsonPath('slots.0', '10:00');
    }

    public function test_directory_skips_long_leave_and_reports_no_slot_when_hours_are_closed(): void
    {
        $this->withoutVite();
        $direct = Doctor::factory()->approved()->create();
        $closed = Doctor::factory()->approved()->create();
        $closed->forceFill(['direct_hours' => []])->save();
        $patient = Patient::factory()->create();
        $end = today()->addDays(68)->setTime(10, 5);
        $direct->leaves()->create(['starts_at' => today(), 'ends_at' => $end]);

        $this->actingAs($patient->user)->get('/doctors')->assertInertia(fn ($page) => $page
            ->where('earliestSlots.'.$direct->id, ['date' => $end->toDateString(), 'time' => '10:30', 'clinic_id' => null])
            ->where('earliestSlots.'.$closed->id, null));
    }
}
