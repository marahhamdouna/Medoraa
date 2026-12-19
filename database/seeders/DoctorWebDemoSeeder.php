<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\Doctor;
use App\Models\Organization;
use App\Models\User;
use App\Models\VisitAlert;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DoctorWebDemoSeeder extends Seeder
{
    private const DOMAIN = '@demo.doctorweb.test';

    private array $accounts = [];
    private array $files = [];
    private array $branches = [];
    private array $reception = [];
    private array $patients = [];
    private Carbon $day;

    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is restricted to local and test environments.');
        }

        if (User::where('email', 'like', '%'.self::DOMAIN)->exists()) {
            $this->command?->info('Demo accounts already present. No changes made.');
            return;
        }

        $this->day = today();
        $credentials = storage_path('app/private/doctorweb-demo-'.Str::uuid().'.txt');
        try {
            DB::transaction(function () use ($credentials) {
                Carbon::withTestNow($this->day->copy()->subDays(60), function () {
                    $this->network();
                    $this->patients();
                });
                $admin = Carbon::withTestNow($this->day->copy()->subDays(60),
                    fn () => $this->account('admin', 'مدير النظام التجريبي', Role::ADMIN, 'male'));
                $this->doctors($admin);

                if (app()->environment('local')) {
                    $lines = ['Medora | LOCAL DEMO ONLY', 'Email | Password | Name | Role', ...$this->accounts];
                    if (file_put_contents($credentials, implode(PHP_EOL, $lines).PHP_EOL, LOCK_EX) === false) {
                        throw new RuntimeException('Could not save the local demo logins.');
                    }
                }
            });
        } catch (Throwable $error) {
            if ($this->files) {
                Storage::disk('credentials')->delete($this->files);
            }
            if (is_file($credentials)) {
                unlink($credentials);
            }
            throw $error;
        }
        if (app()->environment('local')) {
            $this->command?->info("Demo logins: ".$credentials);
        }
    }

    private function account(string $alias, string $name, Role $role, string $gender): User
    {
        $email = $alias.self::DOMAIN;
        $password = Str::random(18);
        $user = User::create(compact('email', 'name', 'password', 'role', 'gender'));
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->accounts[] = implode(' | ', [$email, $password, $name, $role->value]);

        return $user;
    }

    private function network(): void
    {
        $networks = [
            ['مجموعة الندى الطبية', 'ريما منصور', [
                ['عيادات الندى المركزية', 'القدس', 'شارع الزيتون، الطابق الثاني', 'سارة جواد'],
                ['مركز الندى التخصصي', 'رام الله', 'مبنى الربيع، الطابق الأول', 'يارا فارس'],
            ]],
            ['مجموعة بلسَم الصحية', 'هدى جابر', [
                ['عيادات بلسم', 'غزة', 'مبنى البحر، الطابق الأرضي', 'نور هاشم'],
                ['مركز بلسم الطبي', 'نابلس', 'شارع الحدائق، الطابق الثالث', 'آية ناصر'],
            ]],
        ];
        foreach ($networks as $i => [$name, $lead, $branches]) {
            $org = Organization::create(['name' => $name]);
            $manager = $this->account($i ? 'manager2' : 'manager', $lead, Role::STAFF, 'female');
            $org->members()->attach($manager->id, ['role' => 'owner']);
            foreach ($branches as [$clinic, $city, $address, $staff]) {
                $n = count($this->branches) + 1;
                $branch = $org->clinics()->create(['name' => $clinic, 'city' => $city, 'address' => $address]);
                $user = $this->account($n === 1 ? 'reception' : 'reception'.$n, $staff, Role::STAFF, 'female');
                $branch->memberships()->create(['user_id' => $manager->id, 'role' => 'manager', 'is_active' => true]);
                $branch->memberships()->create(['user_id' => $user->id, 'role' => 'reception', 'is_active' => true]);
                DB::table('clinic_events')->insert(['clinic_id' => $branch->id, 'user_id' => $manager->id,
                    'action' => 'assign', 'staff_id' => $user->id, 'created_at' => now()]);
                $this->branches[] = $branch;
                $this->reception[$branch->id] = $user->id;
            }
        }
    }

    private function patients(): void
    {
        $names = ['ليان', 'عمر', 'جنى', 'يزن', 'ريم', 'أحمد', 'ميرا', 'سامي', 'سلمى', 'إياد', 'رنا', 'كريم'];
        foreach (range(0, 23) as $i) {
            $name = $names[$i % 12].' '.['البدر', 'سليم', 'حمدان', 'النجار', 'شاهين'][$i % 5];
            $user = $this->account($i ? 'patient'.($i + 1) : 'patient', $name, Role::PATIENT, $i % 2 ? 'male' : 'female');
            $this->patients[] = $user->patient()->create([
                'medical_history' => ['متابعة دورية', 'زيارة أولى للتقييم', 'متابعة فحص سابق'][$i % 3].' — ملف تجريبي',
                'allergies' => $i % 4 ? 'لا توجد حساسية مسجلة' : 'حساسية موسمية (تجريبي)',
                'current_medications' => $i % 3 ? 'لا يوجد' : 'مستحضر تجريبي أ',
            ]);
        }
    }

    private function doctors(User $admin): void
    {
        $profiles = [
            ['ليلى عادل', 'cardiologist', 'أمراض القلب والأوعية الدموية'],
            ['باسل خليل', 'dermatologist', 'الأمراض الجلدية'],
            ['دانا يوسف', 'pediatrician', 'طب الأطفال وحديثي الولادة'],
            ['رامي ناصر', 'orthopedic', 'جراحة العظام والمفاصل'],
            ['سما يونس', 'neurologist', 'أمراض الأعصاب'],
            ['طارق سامر', 'ophthalmologist', 'طب وجراحة العيون'],
            ['لينا فؤاد', 'gynecologist', 'النساء والتوليد'],
            ['نديم سالم', 'psychiatrist', 'الطب النفسي'],
            ['رغد سليم', 'oncologist', 'طب الأورام'],
            ['سليم فارس', 'anesthesiologist', 'التخدير والعناية المركزة'],
            ['هالة بشير', 'pediatrician', 'طب الأطفال'],
            ['يزن عباس', 'cardiologist', 'طب القلب'],
            ['منى حازم', 'dermatologist', 'الأمراض الجلدية'],
            ['زياد مازن', 'orthopedic', 'جراحة العظام'],
        ];
        foreach ($profiles as $i => [$name, $speciality, $field]) {
            $review = $i >= 12 ? now() : $this->day->copy()->subDays(50);
            $doctor = Carbon::withTestNow($review, function () use ($i, $name, $speciality, $field, $admin) {
                $alias = match ($i) { 0 => 'doctor', 12 => 'pending', 13 => 'rejected', default => 'doctor'.($i + 1) };
                $user = $this->account($alias, $name, Role::DOCTOR, $i % 2 ? 'male' : 'female');
                $qualification = "بكالوريوس الطب والجراحة\nاختصاص في ".$field."\nملف تجريبي للتدريب";
                $doctor = $user->doctor()->create(compact('speciality', 'qualification'));
                $documents = [$this->sample('License', $alias), $this->sample('Certificate', $alias)];
                $application = $doctor->applications()->create(compact('name', 'speciality', 'qualification', 'documents'));
                if ($i !== 12) {
                    $application->decide($admin, $i === 13 ? 'rejected' : 'approved',
                        $i === 13 ? 'يرجى إرفاق نسخة واضحة من شهادة الاختصاص.' : null);
                }
                return $doctor;
            });
            if ($i < 12) {
                $this->schedule($doctor, $i);
            }
        }
    }

    private function schedule(Doctor $doctor, int $i): void
    {
        $minutes = [30, 20, 45][$i % 3];
        $branches = [null, null];
        Carbon::withTestNow($this->day->copy()->subDays(45), function () use ($doctor, $i, $minutes, &$branches) {
            if ($i === 11) {
                $doctor->forceFill(['direct_minutes' => $minutes])->save();
            } else {
                foreach ([0, 1] as $shift) {
                    $branch = $this->branches[($i + $shift) % 4];
                    $branches[$shift] = $branch->id;
                    $practice = $doctor->practices()->create(['clinic_id' => $branch->id, 'duration_minutes' => $minutes]);
                    $practice->forceFill(['hours_defined' => true])->save();
                    foreach (range(1, 7) as $day) {
                        $practice->workingHours()->create(['iso_weekday' => $day,
                            'opens_at' => $shift ? '14:00' : '09:00', 'closes_at' => $shift ? '18:00' : '13:00']);
                    }
                    if (!$shift) {
                        $start = $this->day->copy()->addDays(6)->setTime(9, 0);
                        $practice->closures()->create(['starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
                    }
                }
            }
            $start = $this->day->copy()->addDays(10 + $i % 3);
            $doctor->leaves()->create(['starts_at' => $start, 'ends_at' => $start->copy()->addDays(2)]);
        });

        // Every row uses a different patient per doctor. Today's two shifts use disjoint groups.
        $offsets = [-28, -21, -14, -10, -7, -4, -2, -1, 0, 0, 1, 2, 3, 5, 7, 9, 14, 21];
        $rotations = [0, 12, 1, 13, 2, 14, 3, 15, 0, 12, 0, 12, 1, 13, 2, 14, 3, 15];
        foreach ($offsets as $j => $offset) {
            $patient = $this->patients[($i + $rotations[$j]) % 24];
            $shift = $j % 2;
            $clinic = $branches[$shift];
            $start = $this->day->copy()->addDays($offset)->setTime($shift ? 14 : 9, 0);
            if (!$clinic && $shift) {
                $start->setTime(15, 0);
            } else {
                $start->addMinutes(($i % 4) * $minutes);
            }
            $created = $start->copy()->subDays(max(3, $offset + 1));
            $visit = Carbon::withTestNow($created, function () use ($doctor, $patient, $clinic, $start, $j) {
                $visit = Appointment::create([
                    'doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'clinic_id' => $clinic,
                    'starts_at' => $j === 13 ? $start->copy()->addDay() : $start, 'status' => 'scheduled',
                ]);
                if ($clinic) {
                    $this->deskEvent($visit, 'book');
                }
                return $visit;
            });
            if ($j === 13) {
                $visit->update(['starts_at' => $start]);
                if ($clinic) {
                    $this->deskEvent($visit, 'move');
                }
            }
            if ($j === 3) {
                Carbon::withTestNow($start->copy()->subDay(), fn () => $visit->update(['status' => 'cancelled']));
                continue;
            }
            if ($j === 8 || $j === 10) {
                $visit->shared_at = now();
                $visit->save();
                $this->clinicalEvent($visit, $patient->user_id, 'grant');
            }
            if ($offset < 0 || ($j === 8 && $start->isPast())) {
                Carbon::withTestNow($start, function () use ($visit, $clinic, $offset, $j) {
                    if ($clinic) {
                        $visit->checked_in_at = now();
                        $visit->save();
                        $this->deskEvent($visit, 'arrive');
                    }
                    if ($offset < 0) {
                        $visit->update(['status' => 'completed', 'rating' => 3 + $j % 3,
                            'feedback' => ['شرح واضح ومنظّم', 'استقبال جيد', 'تجربة حجز سهلة'][$j % 3]]);
                    }
                    $this->record($visit, $offset < 0, $j);
                });
            }
        }
        VisitAlert::whereIn('user_id', [$doctor->user_id, ...array_column($this->patients, 'user_id')])
            ->where('starts_at', '<', $this->day)->whereNull('read_at')->update(['read_at' => now()]);
    }

    private function record(Appointment $visit, bool $published, int $index): void
    {
        ClinicalRecord::create([
            'appointment_id' => $visit->id, 'doctor_id' => $visit->doctor_id, 'patient_id' => $visit->patient_id,
            'revision' => 1, 'published_at' => $published ? now() : null,
            'content' => [
                'doctor' => $visit->doctor->user->name, 'patient' => $visit->patient->user->name,
                'clinic' => $visit->clinic?->name, 'date' => $visit->starts_at->toISOString(),
                'diagnosis' => ['تقييم أولي', 'مراجعة نتائج الفحوصات', 'متابعة دورية'][$index % 3].' — مثال تجريبي',
                'notes' => 'بيانات تدريبية فقط، لا تُستخدم للتشخيص أو العلاج.',
                'medicines' => $index % 2 ? [] : [[
                    'name' => 'مستحضر تجريبي أ', 'dose' => 'جرعة افتراضية', 'frequency' => 'تكرار افتراضي',
                    'duration' => 'مدة افتراضية', 'instructions' => 'مثال لعرض الوصفة فقط، غير صالح للاستخدام.',
                ]],
            ],
        ]);
        $this->clinicalEvent($visit, $visit->doctor->user_id, $published ? 'publish' : 'draft');
    }

    private function clinicalEvent(Appointment $visit, int $user, string $action): void
    {
        DB::table('clinical_events')->insert(['appointment_id' => $visit->id, 'patient_id' => $visit->patient_id,
            'user_id' => $user, 'action' => $action, 'created_at' => now()]);
    }

    private function deskEvent(Appointment $visit, string $action): void
    {
        DB::table('clinic_events')->insert(['clinic_id' => $visit->clinic_id, 'appointment_id' => $visit->id,
            'user_id' => $this->reception[$visit->clinic_id], 'action' => $action, 'created_at' => now()]);
    }

    // Text-only PDF placeholders for the private document viewer.
    private function sample(string $label, string $alias): array
    {
        $stream = "BT /F1 18 Tf 48 700 Td (DEMO ONLY - NOT A CREDENTIAL) Tj 0 -40 Td ($label - $alias) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n$stream\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $xref = "xref\n0 6\n0000000000 65535 f \n";
        foreach ($objects as $i => $object) {
            $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n$object\nendobj\n";
        }
        $pdf .= $xref."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".strlen($pdf)."\n%%EOF\n";
        $path = Str::uuid().'.enc';
        $this->files[] = $path;
        Storage::disk('credentials')->put($path, Crypt::encryptString($pdf));

        return ['path' => $path, 'extension' => 'pdf'];
    }
}
