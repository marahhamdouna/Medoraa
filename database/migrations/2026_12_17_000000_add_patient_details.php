<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['allergies', 'current_medications'] as $field) {
            if (! Schema::hasColumn('patients', $field)) {
                Schema::table('patients', fn (Blueprint $table) => $table->text($field)->nullable());
            }
        }
    }

    public function down(): void
    {
        // Preserve existing patient records, including columns imported from older dumps.
    }
};
