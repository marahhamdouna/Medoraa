<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('shared_at')->nullable();
        });
        Schema::create('clinical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->longText('content');
            $table->unsignedInteger('revision');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'published_at']);
        });
        Schema::create('clinical_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->unsignedBigInteger('patient_id');
            $table->unsignedBigInteger('user_id');
            $table->string('action', 40);
            $table->dateTime('created_at');
            $table->index(['patient_id', 'id']);
        });
    }

    public function down(): void
    {
        if (DB::table('clinical_events')->exists() || DB::table('clinical_records')->exists()) {
            throw new RuntimeException('Clinical records or audit events exist. Rollback refused.');
        }
        Schema::dropIfExists('clinical_events');
        Schema::dropIfExists('clinical_records');
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn('shared_at'));
    }
};
