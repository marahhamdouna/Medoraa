<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\ClinicResource\Pages\EditClinic;
use App\Filament\Resources\ClinicResource\StaffRelationManager;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Livewire\Livewire;

class ClinicDeskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(today()->setTime(8, 0));
    }

    public function test_platform_creates_staff_and_assigns_branch_specific_roles(): void
    {
        $org = Organization::create(['name' => 'Org']);
        $a = $org->clinics()->create(['name' => 'First']);
        $b = $org->clinics()->create(['name' => 'Second']);
        $this->post('/register', ['role' => 'staff'])->assertSessionHasErrors('role');
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/desk')->assertForbidden();
        Livewire::test(CreateUser::class)->fillForm(['name' => 'Team member', 'email' => 'desk@example.test', 'role' => 'staff', 'gender' => 'female', 'password' => 'local-Test-789'])->call('create')->assertHasNoFormErrors();
        $staff = User::where('email', 'desk@example.test')->sole();
        $this->get('/admin/clinics/'.$a->id.'/edit')->assertOk();
        Livewire::test(StaffRelationManager::class, ['ownerRecord' => $a, 'pageClass' => EditClinic::class])
            ->callTableAction('create', data: ['user_id' => $staff->id, 'role' => 'manager', 'is_active' => true])->assertHasNoTableActionErrors();
        $b->memberships()->create(['user_id' => $staff->id, 'role' => 'reception']);
        $this->delete('/logout');
        $this->post('/login', ['email' => $staff->email, 'password' => 'local-Test-789'])->assertRedirect('/desk');
        $this->get('/admin')->assertForbidden();
        $this->get('/desk')->assertInertia(fn ($p) => $p->component('desk/index')->has('branches', 2)->where('manager', true));
        $this->get('/desk/'.$b->id)->assertInertia(fn ($p) => $p->where('manager', false)->has('team', 0)->has('events', 0));
        $this->put('/desk/'.$b->id.'/settings', ['name' => 'Tampered'])->assertForbidden();
        $this->put('/desk/'.$a->id.'/settings', ['name' => 'Updated', 'organization_id' => 50, 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertTrue($a->fresh()->is_active);
        $this->assertSame('Updated', $a->fresh()->name);
        $this->assertSame($org->id, $a->fresh()->organization_id);
        $reception = User::factory()->create(['role' => Role::STAFF]);
        $url = '/desk/'.$a->id.'/team';
        $this->post($url, ['email' => $reception->email, 'role' => 'manager'])->assertSessionHasNoErrors();
        $member = $a->memberships()->where('user_id', $reception->id)->sole();
        $this->assertSame('reception', $member->role);
        $this->actingAs($reception)->post($url, ['email' => $staff->email])->assertForbidden();
        $this->get('/desk/'.$b->id)->assertNotFound();
        $this->actingAs($staff)->patch($url.'/'.$member->id)->assertRedirect();
        $this->post($url, ['email' => $reception->email])->assertSessionHasErrors('email');
        $this->actingAs($reception)->get('/desk/'.$a->id)->assertNotFound();
        $this->get('/desk')->assertInertia(fn ($p) => $p->where('branch', null));
    }

    public function test_reception_has_scoped_booking_and_arrival_without_clinical_access(): void
    {
        $org = Organization::create(['name' => 'Org']);
        $a = $org->clinics()->create(['name' => 'First']);
        $b = $org->clinics()->create(['name' => 'Second']);
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create(['medical_history' => 'Confidential']);
        $a->doctors()->attach($doctor);
        $b->doctors()->attach($doctor);
        $staff = User::factory()->create(['role' => 'staff']);
        $a->memberships()->create(['user_id' => $staff->id, 'role' => 'reception']);
        $url = '/desk/'.$a->id;
        $this->actingAs($patient->user)->get($url)->assertForbidden();
        $data = ['doctor_id' => $doctor->id, 'date' => today()->toDateString(), 'email' => $patient->user->email, 'time' => '10:00', 'clinic_id' => $b->id];
        $this->actingAs($staff)->getJson($url.'/slots?'.http_build_query(['date' => $data['date'], 'doctor_id' => $doctor->id]))->assertJsonCount(16, 'slots');
        $this->get('/desk/'.$b->id.'/book')->assertNotFound();
        $this->get($url.'/book')->assertInertia(fn ($p) => $p->component('desk/booking')->where('branch.id', $a->id)->has('doctors', 1));
        $this->post('/desk/'.$b->id.'/book', $data)->assertNotFound();
        $this->post($url.'/book', $data)->assertSessionHasNoErrors();
        $visit = Appointment::sole();
        $this->assertSame($a->id, $visit->clinic_id);
        $this->get($url.'/book/'.$visit->id)->assertInertia(fn ($p) => $p->component('desk/booking')
            ->where('visit.id', $visit->id)->missing('visit.patient_id')->missing('visit.shared_at'));
        $this->get($url)->assertDontSee('Confidential')->assertInertia(fn ($p) => $p->has('visits', 1)->missing('visits.0.patient_id')->missing('visits.0.shared_at')->where('visits.0.patient', $patient->user->name));
        $this->get('/records')->assertForbidden();
        $this->get('/doctor/records/'.$visit->id)->assertForbidden();
        $this->put('/appointments/'.$visit->id.'/consent', [])->assertForbidden();
        $this->post($url.'/book', $data)->assertSessionHasErrors('time');
        $this->post($url.'/book', array_replace($data, ['time' => '08:00']))->assertSessionHasErrors('time');
        $data['time'] = '11:00';
        $data['expected'] = $visit->starts_at->timestamp;
        $this->put($url.'/book/'.$visit->id, $data)->assertSessionHasNoErrors();
        $this->assertSame('11:00', $visit->fresh()->starts_at->format('H:i'));
        $change = $url.'/visits/'.$visit->id;
        $this->patch($change, ['action' => 'cancel', 'expected' => $data['expected']])->assertSessionHasErrors('expected');
        $this->patch($change, ['action' => 'arrive', 'expected' => $visit->fresh()->starts_at->timestamp])->assertSessionHasNoErrors();
        $this->assertNotNull($visit->fresh()->checked_in_at);
        $this->get($url.'/book/'.$visit->id)->assertNotFound();
        $this->patch($change, ['action' => 'completed', 'expected' => $visit->fresh()->starts_at->timestamp])->assertSessionHasErrors('action');
        $foreign = $b->appointments()->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'starts_at' => today()->setTime(13, 0), 'status' => 'scheduled']);
        $this->patch($url.'/visits/'.$foreign->id, ['action' => 'cancel', 'expected' => $foreign->starts_at->timestamp])->assertNotFound();
        $this->assertDatabaseCount('clinic_events', 3);
        $this->actingAs($doctor->user)->get('/appointments')->assertInertia(fn ($p) => $p->where('visits.0.arrived',true));
    }
}
