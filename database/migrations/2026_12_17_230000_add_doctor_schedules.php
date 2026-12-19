<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('doctors', function (Blueprint $table) {
            $table->json('direct_hours')->nullable();
            $table->unsignedSmallInteger('direct_minutes')->default(30);
        });
        Schema::table('clinic_doctor', fn (Blueprint $table) => $table->boolean('hours_defined')->default(false));
        Schema::create('doctor_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['doctor_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('clinic_doctor', fn (Blueprint $table) => $table->dropColumn('hours_defined'));
        Schema::dropIfExists('doctor_leaves');
        Schema::table('doctors', fn (Blueprint $table) => $table->dropColumn(['direct_hours', 'direct_minutes']));
    }
};
