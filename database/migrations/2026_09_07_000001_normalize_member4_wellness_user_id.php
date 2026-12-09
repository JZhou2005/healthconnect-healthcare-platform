<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Move legacy wellness ownership to the current users-based key.
     *
     * The migration is conditional so it is a no-op for databases that have
     * already been corrected to use only user_id.
     */
    public function up(): void
    {
        if (! Schema::hasTable('patient_wellness_logs')
            || ! Schema::hasColumn('patient_wellness_logs', 'patient_id')) {
            return;
        }

        if (! Schema::hasColumn('patient_wellness_logs', 'user_id')) {
            Schema::table('patient_wellness_logs', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('users')
                    ->cascadeOnDelete();
            });
        }

        DB::table('patient_wellness_logs')
            ->whereNull('user_id')
            ->whereNotNull('patient_id')
            ->update(['user_id' => DB::raw('patient_id')]);

        Schema::table('patient_wellness_logs', function (Blueprint $table) {
            $table->dropForeign(['patient_id']);
            $table->dropColumn('patient_id');
        });
    }

    public function down(): void
    {
        // The current schema intentionally has no patient_id column.
    }
};
