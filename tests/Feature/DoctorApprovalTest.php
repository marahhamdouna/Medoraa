<?php

namespace Tests\Feature;

use App\Filament\Resources\DoctorApplicationResource\Pages\ListDoctorApplications;
use App\Models\Doctor;
use App\Models\DoctorApplication;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

class DoctorApprovalTest extends TestCase
{
    use RefreshDatabase;

    private const CONTENT = "%PDF-1.4\nTest document\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('credentials');
    }

    private function documents(): array
    {
        return [
            'license' => UploadedFile::fake()->createWithContent('license.pdf', self::CONTENT),
            'certificates' => [UploadedFile::fake()->createWithContent('degree.pdf', self::CONTENT)],
        ];
    }

    public function test_doctor_requires_review_and_may_resubmit_after_rejection(): void
    {
        $doctor = Doctor::factory()->create();
        $admin = User::factory()->create();
        $patient = Patient::factory()->create()->user;
        $slot = ['doctor_id' => $doctor->id, 'date' => today()->addDays(2)->toDateString(), 'time' => '12:00'];
        $this->actingAs($patient)->get('/doctors')->assertInertia(fn ($page) => $page->has('doctors', 0));
        $this->get('/doctors/'.$doctor->id)->assertNotFound();
        $this->post('/appointments', $slot)->assertSessionHasErrors('doctor_id');
        $this->get('/verification')->assertForbidden();
        $this->post('/verification', $this->documents())->assertForbidden();

        $this->actingAs($doctor->user)->get('/verification')->assertInertia(fn ($page) => $page->where('application.status', 'draft'));
        $this->post('/verification', $this->documents() + ['status' => 'approved'])->assertRedirect('/verification');
        $this->get('/verification')->assertInertia(fn ($page) => $page->where('application.status', 'pending')->missing('application.documents'));
        $this->post('/verification', $this->documents())->assertSessionHasErrors('status');
        $this->post('/profile', ['name' => 'New name', 'email' => $doctor->user->email, 'gender' => 'male',
            'speciality' => 'cardiologist', 'qualification' => 'Revised'])->assertSessionHasErrors('credentials');
        $first = DoctorApplication::sole();
        $this->assertSame('pending', $first->status);
        $this->assertCount(2, Storage::disk('credentials')->allFiles());
        $this->assertStringNotContainsString(self::CONTENT, Storage::disk('credentials')->get($first->documents[0]['path']));
        $link = route('credentials.download', [$first, 0]);
        $this->get($link)->assertForbidden();
        $this->actingAs($patient)->get($link)->assertForbidden();
        $this->get('/admin/doctor-applications')->assertForbidden();
        $this->post('/appointments', $slot)->assertSessionHasErrors('doctor_id');
        $this->actingAs($admin)->get('/admin/doctor-applications')->assertOk();
        $this->assertSame(self::CONTENT, $this->get($link)->assertDownload('license.pdf')->streamedContent());
        $this->get(route('credentials.download', [$first, 10]))->assertNotFound();
        Livewire::test(ListDoctorApplications::class)
            ->callTableAction('review', $first, data: ['decision' => 'rejected', 'reason' => 'Clearer certificate needed'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('rejected', $first->fresh()->status);
        $this->actingAs($doctor->user)->get('/verification')->assertInertia(fn ($page) => $page
            ->where('application.reason', 'Clearer certificate needed')->where('application.status', 'rejected'));
        $this->post('/verification', $this->documents())->assertRedirect('/verification');
        $second = DoctorApplication::latest('id')->first();
        $this->assertNotSame($second->id, $first->id);
        $this->actingAs($admin);
        Livewire::test(ListDoctorApplications::class)
            ->callTableAction('review', $second, data: ['decision' => 'approved'])->assertHasNoTableActionErrors();
        $this->assertSame($admin->id, $second->fresh()->reviewer_id);
        $this->assertTrue($doctor->fresh()->isApproved());
        $this->actingAs($patient)->get('/doctors/'.$doctor->id)->assertOk();
        $this->post('/appointments', $slot)->assertRedirect('/appointments');
        $this->actingAs($doctor->user)->post('/verification', $this->documents())->assertSessionHasErrors('status');
        $this->expectException(ValidationException::class);
        $first->decide($admin, 'approved');
    }

    public function test_missing_oversized_and_invalid_documents_are_rejected(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user)->post('/verification', [])->assertSessionHasErrors(['license', 'certificates']);
        $this->post('/verification', [
            'license' => UploadedFile::fake()->create('note.txt', 10, 'text/plain'),
            'certificates' => [UploadedFile::fake()->create('huge.pdf', 2100, 'application/pdf')],
        ])->assertSessionHasErrors(['license', 'certificates.0']);
        $this->assertDatabaseCount('doctor_applications', 0);
        $this->assertEmpty(Storage::disk('credentials')->allFiles());
    }

    public function test_rejection_requires_reason_and_the_decision_is_final(): void
    {
        $doctor = Doctor::factory()->create();
        $admin = User::factory()->create();
        $this->actingAs($doctor->user)->post('/verification', $this->documents())->assertRedirect('/verification');
        $application = DoctorApplication::sole();
        try {
            $application->decide($admin, 'rejected', '  ');
            $this->fail('Empty rejection reason accepted');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }
        $application->decide($admin, 'approved');
        $this->expectException(ValidationException::class);
        $application->decide($admin, 'rejected', 'Late decision');
    }
}
