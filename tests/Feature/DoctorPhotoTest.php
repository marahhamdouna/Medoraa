<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DoctorPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_photo_is_displayed_and_can_be_replaced_and_removed(): void
    {
        $this->withoutVite();
        $disk = Storage::fake('local');
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();

        $this->actingAs($doctor->user)->from('/profile')->post('/profile/photo', [
            'photo' => UploadedFile::fake()->createWithContent('invalid.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
        ])->assertSessionHasErrors('photo');
        $this->post('/profile/photo', ['photo' => $this->photo()])->assertRedirect('/profile')->assertSessionHasNoErrors();

        $doctor->refresh();
        $path = $doctor->profile_photo_path;
        $url = $doctor->profile_photo_url;
        $disk->assertExists($path);

        $this->actingAs($patient->user)->get('/doctors')->assertInertia(fn ($page) => $page
            ->where('doctors.0.profile_photo_url', $url)->missing('doctors.0.profile_photo_path'));
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post('/profile/photo', ['photo' => $this->photo()])->assertForbidden();
        $this->delete('/profile/photo')->assertForbidden();

        $this->actingAs($doctor->user)->post('/profile/photo', ['photo' => $this->photo()])
            ->assertRedirect('/profile')->assertSessionHasNoErrors();
        $doctor->refresh();
        $disk->assertMissing($path);
        $disk->assertExists($doctor->profile_photo_path);
        $this->assertNotSame($url, $doctor->profile_photo_url);

        $this->delete('/profile/photo')->assertRedirect('/profile');
        $disk->assertDirectoryEmpty('private/doctor-photos');
        $this->assertNull($doctor->fresh()->profile_photo_url);
        $this->get($url)->assertNotFound();
    }

    public function test_unapproved_doctors_can_preview_their_own_photo_only(): void
    {
        Storage::fake('local');
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user)->from('/profile')->post('/profile/photo', ['photo' => $this->photo()])
            ->assertSessionHasNoErrors();
        $url = $doctor->fresh()->profile_photo_url;
        $this->get($url)->assertOk();
        $this->actingAs(Patient::factory()->create()->user)->get($url)->assertNotFound();
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('portrait.webp', file_get_contents(public_path('care/story0.webp')));
    }
}
