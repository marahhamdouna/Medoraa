<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['doctors', 'patients'] as $table) {
            if (DB::table($table)->groupBy('user_id')->havingRaw('count(*) > 1')->exists()) {
                throw new RuntimeException("Resolve duplicate user profiles in {$table} before migrating.");
            }
        }

        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        // Organization roles never grant platform-wide admin access.
        Schema::create('organization_user', function (Blueprint $table) {
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 32);
            $table->timestamps();
            $table->primary(['organization_id', 'user_id']);
            $table->index(['user_id', 'role']);
        });

        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('city')->nullable()->index();
            $table->string('address')->nullable();
            $table->string('phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('clinic_doctor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->decimal('consultation_fee', 12, 3)->nullable();
            $table->char('currency', 3)->nullable();
            $table->timestamps();
            $table->unique(['clinic_id', 'doctor_id']);
            $table->index(['doctor_id', 'is_active']);
        });

        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_doctor_id')->constrained('clinic_doctor')->cascadeOnDelete();
            $table->unsignedTinyInteger('iso_weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();
            $table->unique(['clinic_doctor_id', 'iso_weekday', 'opens_at']);
        });

        Schema::create('practice_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_doctor_id')->constrained('clinic_doctor')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['clinic_doctor_id', 'starts_at', 'ends_at']);
        });

        Schema::table('doctors', function (Blueprint $table) {
            $table->unique('user_id');
            $table->index('speciality');
        });
        Schema::table('patients', fn (Blueprint $table) => $table->unique('user_id'));

        Schema::table('appointments', function (Blueprint $table) {
            // A null location preserves visits booked before clinic onboarding.
            $table->foreignId('clinic_id')->nullable();
            $table->foreign(['clinic_id', 'doctor_id'])
                ->references(['clinic_id', 'doctor_id'])->on('clinic_doctor')->restrictOnDelete();
            $table->index(['clinic_id', 'starts_at']);
            $table->index(['doctor_id', 'starts_at']);
            $table->index(['patient_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('organizations')->exists() || DB::table('appointments')->whereNotNull('clinic_id')->exists()) {
            throw new RuntimeException('Clinic data exists. Export and migrate it before rolling back.');
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['clinic_id', 'doctor_id']);
            foreach (['clinic_id', 'doctor_id', 'patient_id', 'status'] as $column) {
                $table->dropIndex([$column, 'starts_at']);
            }
            $table->dropColumn('clinic_id');
        });
        Schema::table('doctors', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
            $table->dropIndex(['speciality']);
        });
        Schema::table('patients', fn (Blueprint $table) => $table->dropUnique(['user_id']));
        foreach (['practice_closures', 'working_hours', 'clinic_doctor', 'clinics', 'organization_user', 'organizations'] as $name) {
            Schema::drop($name);
        }
    }
};
