<?php

namespace Tests\Feature;

use App\Filament\Resources\ClinicResource\Pages\CreateClinic;
use App\Filament\Resources\ClinicResource\Pages\EditClinic;
use App\Filament\Resources\ClinicResource\PracticesRelationManager;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Organization;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class ClinicNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_clinic_administration_and_doctor_assignment(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $this->actingAs($doctor->user)->get('/admin/clinics')->assertForbidden();
        $this->actingAs(User::factory()->create());
        $organization = Organization::create(['name' => 'Example']);
        $this->get('/admin/clinics/create')->assertOk()->assertSee('المؤسسة');
        Livewire::test(CreateClinic::class)
            ->fillForm(['name' => 'Main', 'organization_id' => $organization->id, 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();
        $clinic = $organization->clinics()->sole();
        $this->get('/admin/clinics/'.$clinic->id.'/edit')->assertOk();
        Livewire::test(PracticesRelationManager::class, [
            'ownerRecord' => $clinic,
            'pageClass' => EditClinic::class,
        ])->callTableAction('create', data: [
            'doctor_id' => $doctor->id, 'is_active' => true,
            'duration_minutes' => 30, 'consultation_fee' => 75, 'currency' => 'USD',
        ])->assertHasNoTableActionErrors();
        $this->assertTrue($doctor->bookableClinics()->sole()->is($clinic));
        $this->get('/admin/clinics')->assertOk()->assertSee('Main');
    }

    public function test_membership_and_appointments_are_specific_to_each_organization(): void
    {
        $one = Organization::create(['name' => 'One']);
        $two = Organization::create(['name' => 'Two']);
        $north = $one->clinics()->create(['name' => 'North']);
        $south = $two->clinics()->create(['name' => 'South']);
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();
        $one->members()->attach($doctor->user_id, ['role' => 'owner']);
        $this->assertSame('owner', $doctor->user->organizations()->first()->pivot->role);
        $this->assertFalse($doctor->user->organizations()->whereKey($two->id)->exists());
        $this->actingAs($doctor->user)->get('/admin')->assertForbidden();
        $north->practices()->create(['doctor_id' => $doctor->id, 'duration_minutes' => 30]);
        $south->practices()->create(['doctor_id' => $doctor->id, 'duration_minutes' => 45]);
        $this->assertCount(2, $doctor->clinics);
        $this->actingAs($patient->user);
        $this->get('/doctors/'.$doctor->id)->assertInertia(fn ($page) => $page
            ->has('doctor.bookable_clinics', 2)->missing('doctor.bookable_clinics.0.organization_id')
            ->missing('doctor.bookable_clinics.0.pivot')->missing('doctor.appointments'));
        $slot = ['doctor_id' => $doctor->id, 'date' => now()->addDays(2)->toDateString(), 'time' => '09:30'];
        $this->post('/appointments', $slot)->assertSessionHasErrors('clinic_id');
        $this->post('/appointments', $slot + ['clinic_id' => $north->id, 'organization_id' => $two->id])
            ->assertRedirect('/appointments');
        $this->post('/appointments', $slot + ['clinic_id' => $south->id])->assertSessionHasErrors('time');
        $this->assertSame(1, $one->appointments()->count());
        $this->assertSame(0, $two->appointments()->count());
        $this->assertTrue($one->appointments()->first()->clinic->is($north));
        $this->get('/appointments')->assertInertia(fn ($page) => $page->where('appointments.0.clinic.name', 'North'));
        $this->actingAs(User::factory()->create())->get('/admin/appointments/'.Appointment::first()->id.'/edit')->assertOk();
    }

    public function test_old_visits_survive_clinic_onboarding_without_being_reassigned(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();
        $visit = $patient->appointments()->create([
            'doctor_id' => $doctor->id, 'starts_at' => now()->subDay(), 'status' => 'scheduled',
        ]);
        $clinic = Organization::create(['name' => 'Org'])->clinics()->create(['name' => 'Clinic']);
        $clinic->doctors()->attach($doctor);
        $visit->update(['status' => 'completed']);
        $this->assertNull($visit->fresh()->clinic_id);
        $this->assertSame(0, $clinic->appointments()->count());
        $this->assertSame(1, $patient->appointments()->count());
    }

    public function test_inactive_or_unrelated_clinics_cannot_be_booked(): void
    {
        $org = Organization::create(['name' => 'Network']);
        $clinic = $org->clinics()->create(['name' => 'Branch']);
        $doctor = Doctor::factory()->approved()->create();
        $this->actingAs(Patient::factory()->create()->user);
        $slot = ['doctor_id' => $doctor->id, 'date' => now()->addDay()->toDateString(), 'time' => '15:00'];
        $this->post('/appointments', $slot + ['clinic_id' => $clinic->id])->assertSessionHasErrors('clinic_id');
        $practice = $clinic->practices()->create(['doctor_id' => $doctor->id, 'is_active' => false]);
        $this->post('/appointments', $slot)->assertSessionHasErrors('clinic_id');
        $this->post('/appointments', $slot + ['clinic_id' => $clinic->id])->assertSessionHasErrors('clinic_id');
        $practice->update(['is_active' => true]);
        $clinic->update(['is_active' => false]);
        $this->post('/appointments', $slot + ['clinic_id' => $clinic->id])->assertSessionHasErrors('clinic_id');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_database_rejects_invalid_doctor_clinic_pair_even_without_model_events(): void
    {
        $clinic = Organization::create(['name' => 'Org'])->clinics()->create(['name' => 'Clinic']);
        $clinic->doctors()->attach(Doctor::factory()->approved()->create());
        $row = ['clinic_id' => $clinic->id, 'doctor_id' => Doctor::factory()->approved()->create()->id,
            'patient_id' => Patient::factory()->create()->id, 'starts_at' => now(), 'status' => 'scheduled'];
        $this->expectException(QueryException::class);
        DB::table('appointments')->insert($row);
    }

    public function test_practice_has_its_own_hours_closures_and_fee(): void
    {
        $org = Organization::create(['name' => 'Org']);
        $clinic = $org->clinics()->create(['name' => 'Clinic']);
        $practice = $clinic->practices()->create(['doctor_id' => Doctor::factory()->approved()->create()->id,
            'consultation_fee' => 40, 'currency' => 'USD', 'duration_minutes' => 30]);
        $this->assertSame('40.000', $practice->fresh()->consultation_fee);
        $hours = $practice->workingHours()->create(['iso_weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '12:00']);
        $this->assertTrue($hours->practice->is($practice));
        $closure = $practice->closures()->create(['starts_at' => now(), 'ends_at' => now()->addHours(2)]);
        $this->assertTrue($closure->practice->is($practice));
        $this->expectException(ValidationException::class);
        $practice->workingHours()->create(['iso_weekday' => 1, 'opens_at' => '17:00', 'closes_at' => '12:00']);
    }
}
