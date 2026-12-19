<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class StandaloneScreensTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_keep_the_directory_query_after_login(): void
    {
        $this->withoutVite();
        $this->get('/login')->assertInertia(fn ($p) => $p->component('auth/account')->where('register', false));
        $this->get('/register')->assertInertia(fn ($p) => $p->component('auth/account')->where('register', true));
        $patient = Patient::factory()->create();
        $this->post('/login?q=cardiologist', ['email' => $patient->user->email, 'password' => 'password'])->assertRedirect('/doctors?q=cardiologist');
        $this->get('/login')->assertRedirect();
        $this->get('/register')->assertRedirect();
    }

    public function test_booking_page_is_scoped_to_approved_doctors_and_the_patients_own_upcoming_visits(): void
    {
        $this->withoutVite();
        $doctor = Doctor::factory()->approved()->create();
        $other = Doctor::factory()->create();
        $patient = Patient::factory()->create();
        $this->actingAs($doctor->user)->get('/appointments/new')->assertForbidden();
        $this->actingAs($patient->user)->get('/appointments/new')->assertInertia(fn ($p) => $p->component('appointments/booking')->has('available_doctors', 1));
        $this->get('/appointments/new?doctor='.$other->id)->assertNotFound();
        $this->get('/appointments/new?doctor='.$doctor->id)->assertInertia(fn ($p) => $p->where('doctor.id', $doctor->id)->missing('doctor.appointments'));
        $visit = $patient->appointments()->create(['doctor_id' => $doctor->id, 'starts_at' => today()->addDay()->setTime(10, 0), 'status' => 'scheduled']);
        $url = '/appointments/'.$visit->id.'/reschedule';
        $this->get($url)->assertInertia(fn ($p) => $p->where('visit.id', $visit->id)->missing('visit.patient_id'));
        $this->actingAs(Patient::factory()->create()->user)->get($url)->assertNotFound();
        $visit->update(['status' => 'cancelled']);
        $this->actingAs($patient->user)->get($url)->assertNotFound();
    }
}
