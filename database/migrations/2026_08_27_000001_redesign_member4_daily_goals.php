<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('patient_wellness_logs', 'hydration_volume_ml')) {
            Schema::table('patient_wellness_logs', function (Blueprint $table) {
                $table->unsignedInteger('hydration_volume_ml')->nullable()->after('hydration_ml');
            });
        }

        if (! Schema::hasColumn('patient_wellness_logs', 'exercise_type')) {
            Schema::table('patient_wellness_logs', function (Blueprint $table) {
                $table->string('exercise_type', 50)->nullable()->after('exercise_minutes');
            });
        }

        DB::table('patient_wellness_logs')
            ->whereNull('hydration_volume_ml')
            ->whereNotNull('hydration_ml')
            ->update(['hydration_volume_ml' => DB::raw('hydration_ml')]);

        if (! Schema::hasColumn('health_targets', 'target_category')) {
            Schema::table('health_targets', function (Blueprint $table) {
                $table->string('target_category', 30)->nullable()->after('target_title');
            });
        }

        if (! Schema::hasColumn('health_targets', 'frequency')) {
            Schema::table('health_targets', function (Blueprint $table) {
                $table->string('frequency', 20)->default('daily')->after('unit');
            });
        }

        DB::table('health_targets')
            ->whereNull('target_category')
            ->update(['target_category' => DB::raw('target_type')]);
    }

    public function down(): void
    {
        Schema::table('patient_wellness_logs', function (Blueprint $table) {
            $table->dropColumn(['hydration_volume_ml', 'exercise_type']);
        });

        Schema::table('health_targets', function (Blueprint $table) {
            $table->dropColumn(['target_category', 'frequency']);
        });
    }
};
