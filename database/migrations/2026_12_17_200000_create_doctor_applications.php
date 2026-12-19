<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->string('status', 16)->default('pending');
            $table->boolean('legacy')->default(false);
            $table->string('name');
            $table->string('speciality')->nullable();
            $table->text('qualification')->nullable();
            $table->json('documents')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['doctor_id', 'id']);
            $table->index(['status', 'created_at']);
        });

        // Grandfather only the profiles present at migration time, never subsequent registrations.
        $now = now();
        DB::table('doctor_applications')->insertUsing(
            ['doctor_id', 'status', 'legacy', 'name', 'speciality', 'qualification', 'created_at', 'updated_at'],
            DB::table('doctors as d')->join('users as u', 'u.id', '=', 'd.user_id')
                ->selectRaw('d.id, ?, 1, u.name, d.speciality, d.qualification, ?, ?', ['approved', $now, $now])
        );
    }

    public function down(): void
    {
        if (DB::table('doctor_applications')->where('legacy', false)->exists()
            || DB::table('doctors')->whereNotIn('id', DB::table('doctor_applications')->select('doctor_id'))->exists()) {
            throw new RuntimeException('Rollback would discard applications or approve new doctors on replay.');
        }
        Schema::drop('doctor_applications');
    }
};
