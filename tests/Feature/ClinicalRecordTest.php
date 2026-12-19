<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClinicalRecordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function visit(Doctor $doctor, Patient $patient, int $hours = 1): Appointment
    {
        return $patient->appointments()->create(['doctor_id' => $doctor->id, 'starts_at' => now()->subHours($hours), 'status' => 'scheduled']);
    }

    private function report(Appointment $visit): array
    {
        return ['patient_id' => $visit->patient_id, 'expected' => $visit->starts_at->timestamp,
            'revision' => 0, 'publish' => false, 'diagnosis' => 'Test diagnosis', 'notes' => 'Private note',
            'medicines' => [['name' => 'Example', 'dose' => 'Dose field', 'duration' => 'Duration field', 'frequency' => 'Frequency field']]];
    }

    public function test_encrypted_drafts_publication_and_record_lock(): void
    {
        $patient = Patient::factory()->create();
        $doctor = Doctor::factory()->approved()->create();
        $visit = $this->visit($doctor, $patient);
        $url = '/doctor/records/'.$visit->id;
        $data = $this->report($visit);
        $this->actingAs(User::factory()->create())->get('/records')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->get('/admin/users/'.$patient->user_id.'/edit')->assertOk()->assertDontSee('medical_history');
        $this->actingAs($patient->user)->put($url, $data)->assertForbidden();
        $this->actingAs(Doctor::factory()->approved()->create()->user)->put($url, $data)->assertNotFound();
        $this->actingAs($doctor->user)->get($url)->assertOk();
        $invalid = $data;
        unset($invalid['medicines'][0]['dose']);
        $this->put($url, $invalid)->assertSessionHasErrors('medicines.0.dose');
        $this->put($url, $data)->assertRedirect($url);
        $this->assertStringNotContainsString('Private note', DB::table('clinical_records')->value('content'));
        $this->actingAs($patient->user)->get('/records')->assertInertia(fn ($p) => $p->has('records', 0));
        $data['publish'] = true;
        $this->actingAs($doctor->user)->put($url, $data)->assertSessionHasErrors('revision');
        $data['revision'] = 1;
        $this->put($url, $data)->assertRedirect($url);
        $this->assertSame('completed', $visit->fresh()->status->value);
        $this->get($url)->assertInertia(fn ($p) => $p->where('record.content.diagnosis', 'Test diagnosis'));
        $data['revision'] = 2;
        $this->put($url, $data)->assertSessionHasErrors('revision');
        $this->actingAs($patient->user)->get('/records')->assertInertia(fn ($p) => $p->where('records.0.content.medicines.0.name', 'Example'));
        $this->actingAs(Patient::factory()->create()->user)->get('/records')->assertInertia(fn ($p) => $p->has('records', 0));
        $this->expectException(ValidationException::class);
        $visit->fresh()->update(['patient_id' => Patient::factory()->create()->id]);
    }

    public function test_consent_is_per_visit_and_revocable_and_only_shares_final_records(): void
    {
        $patient = Patient::factory()->create(['allergies' => 'Test allergy']);
        $first = Doctor::factory()->approved()->create();
        $doctor = Doctor::factory()->approved()->create();
        $previous = $this->visit($first, $patient, 40);
        $draft = $this->visit($first, $patient, 30);
        $this->actingAs($first->user)->put('/doctor/records/'.$previous->id, array_replace($this->report($previous), ['publish' => true]))->assertSessionHasNoErrors();
        $this->put('/doctor/records/'.$draft->id, $this->report($draft))->assertSessionHasNoErrors();
        $visit = $this->visit($doctor, $patient);
        $url = '/doctor/records/'.$visit->id;
        $shared = $url.'/shared?patient_id='.$patient->id;
        $consent = '/appointments/'.$visit->id.'/consent';
        $data = ['doctor_id' => $doctor->id, 'share' => true, 'expected' => $visit->starts_at->timestamp];
        $this->actingAs($doctor->user)->get($url)->assertInertia(fn ($p) => $p->has('prior', 0)->missing('profile'));
        $this->getJson($shared)->assertForbidden();
        $this->put($consent, $data)->assertForbidden();
        $this->actingAs(Patient::factory()->create()->user)->put($consent, $data)->assertNotFound();
        $this->actingAs($patient->user)->put($consent, $data)->assertSessionHasNoErrors();
        $this->actingAs($first->user)->getJson($shared)->assertNotFound();
        $this->actingAs($doctor->user)->getJson($shared)->assertOk()->assertJsonCount(1, 'records')->assertJsonPath('profile.allergies', 'Test allergy');
        $this->assertDatabaseHas('clinical_events', ['action' => 'shared_view', 'user_id' => $doctor->user_id]);
        $this->getJson('/doctor/records/'.$this->visit($doctor, $patient, 3)->id.'/shared?patient_id='.$patient->id)->assertForbidden();
        $this->actingAs($patient->user)->put($consent, array_replace($data, ['share' => false]))->assertSessionHasNoErrors();
        $this->actingAs($doctor->user)->getJson($shared)->assertForbidden();
        $this->actingAs($patient->user)->put($consent, $data);
        $this->travel(25)->hours();
        $this->actingAs($doctor->user)->getJson($shared)->assertForbidden();
    }

    public function test_reschedule_and_completion_revoke_access(): void
    {
        $doctor = Doctor::factory()->approved()->create();
        $patient = Patient::factory()->create();
        $visit = $patient->appointments()->create(['doctor_id' => $doctor->id, 'starts_at' => today()->addDay()->setTime(10, 0), 'status' => 'scheduled']);
        $this->actingAs($doctor->user)->get('/doctor/records/'.$visit->id)->assertNotFound();
        $data = ['doctor_id' => $doctor->id, 'share' => true, 'expected' => $visit->starts_at->timestamp];
        $url = '/appointments/'.$visit->id;
        $this->actingAs($patient->user)->put($url.'/consent', $data)->assertSessionHasNoErrors();
        $this->assertNotNull($visit->fresh()->shared_at);
        $this->patch($url, $data + ['date' => today()->addDay()->toDateString(), 'time' => '11:00'])->assertSessionHasNoErrors();
        $this->assertNull($visit->fresh()->shared_at);
        $data['expected'] = $visit->fresh()->starts_at->timestamp;
        $this->put($url.'/consent', $data)->assertSessionHasNoErrors();
        $this->travelTo(today()->addDay()->setTime(11, 10));
        $this->actingAs($doctor->user)->put('/doctor/records/'.$visit->id, array_replace($this->report($visit->fresh()), ['publish' => true, 'medicines' => []]))->assertSessionHasNoErrors();
        $this->assertNull($visit->fresh()->shared_at);
        $this->getJson('/doctor/records/'.$visit->id.'/shared?patient_id='.$patient->id)->assertForbidden();
    }
}
