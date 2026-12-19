<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;

class DoctorWebTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_registration_and_login(): void
    {
        $this->get('/')->assertOk();
        $fields = ['first_name' => 'Test', 'last_name' => 'User', 'email' => 'test@example.com', 'password' => 'aLocalPassword', 'gender' => 'male'];
        $this->post('/register', $fields + ['role' => 'admin'])->assertSessionHasErrors('role');
        $this->assertDatabaseCount('users', 0);
        $this->post('/register', $fields + ['role' => 'doctor', 'speciality' => 'ENT', 'qualification' => 'MD'])->assertRedirect('/verification');
        $this->get('/appointments')->assertRedirect('/verification');
        $this->delete('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/appointments')->assertRedirect('/');
        $this->post('/login', $fields)->assertRedirect('/verification');
    }

    public function test_patient_booking_and_profile(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $this->post('/register', ['first_name' => 'A', 'last_name' => 'Patient', 'email' => 'p@example.com', 'password' => 'myPassword', 'gender' => 'male', 'role' => 'patient'])->assertRedirect('/doctors');
        $this->get('/doctors')->assertOk();
        $this->get('/profile')->assertOk();
        $this->post('/profile', ['name' => 'Patient', 'email' => 'p@example.com', 'gender' => 'male', 'allergies' => 'test'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('patients', ['allergies' => 'test']);
        $slot = ['doctor_id' => $doctor->id, 'date' => now()->addDay()->toDateString(), 'time' => '14:00'];
        $this->post('/appointments', $slot)->assertRedirect('/appointments');
        $this->post('/appointments', $slot)->assertSessionHasErrors('time');
        $this->assertDatabaseCount('appointments', 1);
        $this->get('/appointments')->assertOk();
        $this->get('/doctors/'.$doctor->id)->assertOk()->assertInertia(fn ($page) => $page->component('doctors/show')->missing('doctor.appointments'));
        $this->get('/admin')->assertForbidden();
        $this->actingAs($doctor->user)->post('/appointments', $slot)->assertForbidden();
    }

    public function test_admin_logout_ends_the_shared_session(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/profile')->assertRedirect('/');
    }

    public function test_admin_languages(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('dir="rtl"', false)->assertSee('تسجيل الدخول');
        $this->actingAs(User::factory()->create());
        $this->get('/admin')->assertOk()->assertSee('المواعيد القادمة')->assertSee('لا توجد مواعيد قادمة.');
        $this->get('/admin/users/create')->assertOk()->assertSee('بيانات الحساب');
        $this->get('/admin/appointments/create')->assertOk()->assertSee('التاريخ والوقت');
        $this->withUnencryptedCookie('dw_language', 'en');
        $this->get('/admin')->assertOk()->assertSee('dir="ltr"', false)->assertSee('Upcoming appointments');
        $this->get('/admin/users')->assertOk()->assertSee('Users');
        $this->get('/admin/appointments/create')->assertOk()->assertSee('Date &amp; time', false);
        $this->withUnencryptedCookie('dw_language', 'invalid')->get('/admin')->assertSee('dir="rtl"', false);
    }

    public function test_admin_pages(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->actingAs(User::factory()->create());
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();
        $booking = $patient->appointments()->create(['doctor_id' => $doctor->id, 'starts_at' => today()->addDay()->setTime(10,0), 'status' => 'scheduled']);
        foreach (['', '/users', '/users/create', '/users/'.$doctor->user_id.'/edit', '/appointments', '/appointments/create', '/appointments/'.$booking->id.'/edit'] as $path) {
            $this->get('/admin'.$path)->assertOk();
        }
    }
}
