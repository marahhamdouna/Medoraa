<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorLeave;
use App\Models\Organization;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class DoctorScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_hours_limit_patient_booking_and_allow_split_shifts_and_closed_days(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create()->user;
        $date = today()->addDays(3);
        $params = ['doctor_id' => $doctor->id, 'date' => $date->toDateString()];
        $url = '/appointments/slots?'.http_build_query($params);
        $this->actingAs($patient)->getJson($url)->assertJsonCount(16, 'slots')->assertJsonPath('slots.15', '16:30');
        $this->post('/appointments', $params + ['time' => '17:00'])->assertSessionHasErrors('time');
        $shift = ['iso_weekday' => $date->isoWeekday(), 'opens_at' => '09:15', 'closes_at' => '10:40'];
        $this->put('/doctor/hours', ['hours' => [], 'duration' => 30])->assertForbidden();
        $this->actingAs($doctor->user)->get('/appointments')->assertInertia(fn ($page) => $page->component('appointments/doctor')->has('schedules.0.hours', 7));
        $this->put('/doctor/hours', ['hours' => [$shift, $shift], 'duration' => 40])->assertSessionHasErrors('hours');
        $this->put('/doctor/hours', ['hours' => [$shift, array_replace($shift, ['opens_at' => '12:00', 'closes_at' => '12:40'])], 'duration' => 40])->assertSessionHasNoErrors();
        $this->actingAs($patient)->getJson($url)->assertExactJson(['slots' => ['09:15', '09:55', '12:00'], 'duration' => 40]);
        $this->post('/appointments', $params + ['time' => '09:20'])->assertSessionHasErrors('time');
        $this->post('/appointments', $params + ['time' => '09:15'])->assertRedirect('/appointments');
        $this->assertSame('09:55', Appointment::sole()->finishes_at->format('H:i'));
        $this->actingAs($doctor->user)->put('/doctor/hours', ['duration' => 30, 'hours' => []])->assertSessionHasNoErrors();
        $this->actingAs($patient)->getJson($url)->assertJsonCount(0, 'slots');
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_cross_clinic_overlap_closures_and_owner_only_leave_and_visit_actions(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $other = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create()->user;
        $org = Organization::create(['name' => 'Clinic group']);
        $a = $org->clinics()->create(['name' => 'A']);
        $b = $org->clinics()->create(['name' => 'B']);
        $a->practices()->create(['doctor_id' => $doctor->id, 'duration_minutes' => 45]);
        $practice = $b->practices()->create(['doctor_id' => $doctor->id]);
        $date = today()->addDays(2);
        $practice->closures()->create(['starts_at' => $date->copy()->setTime(10, 10), 'ends_at' => $date->copy()->setTime(10, 20)]);
        $params = ['doctor_id' => $doctor->id, 'date' => $date->toDateString()];
        $this->actingAs($patient)->post('/appointments', $params + ['time' => '09:00', 'clinic_id' => $a->id])->assertRedirect('/appointments');
        foreach (['09:30', '10:00'] as $time) {
            $this->post('/appointments', $params + ['time' => $time, 'clinic_id' => $b->id])->assertSessionHasErrors('time');
        }
        $url = '/doctor/visits/'.Appointment::sole()->id;
        $leave = ['from' => $date->toDateString(), 'until' => $date->copy()->addDay()->toDateString()];
        $this->actingAs($other->user)->patch($url, ['status' => 'cancelled'])->assertNotFound();
        $this->put('/doctor/hours', ['clinic_id' => $a->id, 'duration' => 30, 'hours' => []])->assertNotFound();
        $this->actingAs($doctor->user)->patch($url, ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->post('/doctor/leaves', $leave)->assertSessionHasErrors('from');
        $this->patch($url, ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->post('/doctor/leaves', $leave)->assertSessionHasNoErrors();
        $this->post('/doctor/leaves', $leave)->assertSessionHasErrors('from');
        $remove = '/doctor/leaves/'.DoctorLeave::sole()->id;
        $this->actingAs($other->user)->delete($remove)->assertNotFound();
        foreach ([$a, $b] as $clinic) {
            $this->actingAs($patient)->post('/appointments', ['doctor_id' => $doctor->id, 'date' => $leave['until'], 'time' => '09:00', 'clinic_id' => $clinic->id])->assertSessionHasErrors('time');
        }
        $this->actingAs($doctor->user)->delete($remove)->assertRedirect();
        $this->actingAs($patient)->post('/appointments', $params + ['time' => '09:00', 'clinic_id' => $b->id])->assertRedirect('/appointments');
        $this->actingAs($doctor->user)->put('/doctor/hours', ['clinic_id' => $b->id, 'duration' => 20, 'hours' => []])->assertSessionHasNoErrors();
        $this->actingAs($patient)->getJson('/appointments/slots?'.http_build_query($params + ['clinic_id' => $b->id]))->assertExactJson(['slots' => [], 'duration' => 20]);
        $this->actingAs($doctor->user)->put('/doctor/hours', ['clinic_id' => $b->id, 'duration' => 20, 'hours' => [
            ['iso_weekday' => $date->isoWeekday(), 'opens_at' => '11:00', 'closes_at' => '12:00'],
        ]])->assertSessionHasNoErrors();
        $this->actingAs($patient)->getJson('/appointments/slots?'.http_build_query($params + ['clinic_id' => $b->id]))->assertExactJson(['slots' => ['11:00', '11:20', '11:40'], 'duration' => 20]);
        $this->travel(4)->days();
        $this->actingAs($doctor->user)->patch('/doctor/visits/'.Appointment::latest('id')->first()->id, ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointments', ['status' => 'completed']);
    }
}
