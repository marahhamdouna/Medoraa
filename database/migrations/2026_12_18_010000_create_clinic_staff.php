<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['clinic_id', 'user_id']);
            $table->index(['user_id', 'is_active']);
        });
        Schema::table('appointments', fn (Blueprint $t) => $t->dateTime('checked_in_at')->nullable());
        Schema::create('clinic_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('clinic_id');
            $t->unsignedBigInteger('user_id');
            $t->string('action', 32);
            $t->unsignedBigInteger('appointment_id')->nullable();
            $t->unsignedBigInteger('staff_id')->nullable();
            $t->dateTime('created_at');
            $t->index(['clinic_id', 'id']);
        });
    }

    public function down(): void
    {
        if (DB::table('clinic_events')->exists() || DB::table('clinic_memberships')->exists() || DB::table('users')->where('role', 'staff')->exists()) {
            throw new RuntimeException('Clinic staff data exists. Rollback refused.');
        }
        Schema::dropIfExists('clinic_events');
        Schema::dropIfExists('clinic_memberships');
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('checked_in_at'));
    }
};
