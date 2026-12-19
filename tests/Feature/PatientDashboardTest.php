<?php

namespace Tests\Feature;

use App\Models\ClinicalRecord;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class PatientDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_only_returns_the_patients_own_summary(): void
    {
        $this->withoutVite();
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->approved()->create();
        $this->actingAs($doctor->user)->get('/dashboard')->assertForbidden();
        $this->actingAs($patient->user)->get('/dashboard')->assertInertia(fn ($p) => $p
            ->component('patients/index')->where('nextVisit', null)->where('lastReport', null)->has('updates', 0));

        $other = Patient::factory()->create();
        foreach ([$patient, $other] as $i => $owner) {
            $owner->appointments()->create(['doctor_id' => $doctor->id, 'status' => 'scheduled',
                'starts_at' => today()->addDays(3 - $i)->setTime(10, 0)]);
            $visit = $owner->appointments()->create(['doctor_id' => $doctor->id, 'status' => 'completed',
                'starts_at' => today()->subDays(3 - $i)->setTime(10, 0)]);
            ClinicalRecord::create([
                'patient_id' => $owner->id, 'appointment_id' => $visit->id, 'doctor_id' => $doctor->id,
                'content' => ['doctor' => 'Test '.$i, 'date' => $visit->starts_at, 'notes' => 'Private notes'],
                'revision' => 1, 'published_at' => now()->subHours(2 - $i),
            ]);
        }
        $draft = $patient->appointments()->create(['doctor_id' => $doctor->id, 'status' => 'scheduled',
            'starts_at' => now()->subHour()]);
        ClinicalRecord::create(['patient_id' => $patient->id, 'appointment_id' => $draft->id,
            'doctor_id' => $doctor->id, 'content' => ['doctor' => 'Draft'], 'revision' => 1]);

        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p
            ->where('lastReport.doctor', 'Test 0')->missing('lastReport.notes')->missing('lastReport.content')
            ->where('nextVisit.starts_at', today()->addDays(3)->setTime(10, 0)->toISOString())
            ->has('updates', 3)->missing('nextVisit.patient_id'));
    }

    public function test_patient_sign_in_without_a_search_opens_dashboard(): void
    {
        $user = Patient::factory()->create()->user;
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }
}
