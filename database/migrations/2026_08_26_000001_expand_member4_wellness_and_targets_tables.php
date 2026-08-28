<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->expandWellnessLogs();
        $this->expandHealthTargets();
        $this->expandNotifications();
    }

    private function expandWellnessLogs(): void
    {
        if (! Schema::hasTable('patient_wellness_logs')) {
            Schema::create('patient_wellness_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('log_date');
                $table->unsignedInteger('hydration_ml')->nullable();
                $table->unsignedInteger('step_count')->nullable();
                $table->decimal('sleep_hours', 4, 2)->nullable();
                $table->decimal('weight_kg', 5, 2)->nullable();
                $table->decimal('blood_glucose_level', 6, 2)->nullable();
                $table->string('mood_note', 200)->nullable();
                $table->unsignedInteger('exercise_minutes')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'log_date']);
            });

            return;
        }

        $columns = [
            'user_id' => fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete(),
            'log_date' => fn (Blueprint $table) => $table->date('log_date')->nullable()->after('user_id'),
            'hydration_ml' => fn (Blueprint $table) => $table->unsignedInteger('hydration_ml')->nullable()->after('log_date'),
            'step_count' => fn (Blueprint $table) => $table->unsignedInteger('step_count')->nullable()->after('hydration_ml'),
            'sleep_hours' => fn (Blueprint $table) => $table->decimal('sleep_hours', 4, 2)->nullable()->after('step_count'),
            'weight_kg' => fn (Blueprint $table) => $table->decimal('weight_kg', 5, 2)->nullable()->after('sleep_hours'),
            'blood_glucose_level' => fn (Blueprint $table) => $table->decimal('blood_glucose_level', 6, 2)->nullable()->after('weight_kg'),
            'mood_note' => fn (Blueprint $table) => $table->string('mood_note', 200)->nullable()->after('blood_glucose_level'),
            'exercise_minutes' => fn (Blueprint $table) => $table->unsignedInteger('exercise_minutes')->nullable()->after('mood_note'),
        ];

        foreach ($columns as $name => $addColumn) {
            if (! Schema::hasColumn('patient_wellness_logs', $name)) {
                Schema::table('patient_wellness_logs', $addColumn);
            }
        }

        if (Schema::hasColumn('patient_wellness_logs', 'hydration_liters')) {
            DB::table('patient_wellness_logs')
                ->whereNull('hydration_ml')
                ->whereNotNull('hydration_liters')
                ->update(['hydration_ml' => DB::raw('ROUND(hydration_liters * 1000)')]);
        }
    }

    private function expandHealthTargets(): void
    {
        if (! Schema::hasTable('health_targets')) {
            Schema::create('health_targets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('target_title', 50);
                $table->string('target_description', 200)->nullable();
                $table->string('target_type', 40);
                $table->decimal('target_value', 10, 2);
                $table->decimal('current_value', 10, 2)->nullable();
                $table->string('unit', 30);
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });

            return;
        }

        $columns = [
            'user_id' => fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete(),
            'target_title' => fn (Blueprint $table) => $table->string('target_title', 50)->nullable()->after('user_id'),
            'target_description' => fn (Blueprint $table) => $table->string('target_description', 200)->nullable()->after('target_title'),
            'target_type' => fn (Blueprint $table) => $table->string('target_type', 40)->nullable()->after('target_description'),
            'target_value' => fn (Blueprint $table) => $table->decimal('target_value', 10, 2)->nullable()->after('target_type'),
            'current_value' => fn (Blueprint $table) => $table->decimal('current_value', 10, 2)->nullable()->after('target_value'),
            'unit' => fn (Blueprint $table) => $table->string('unit', 30)->nullable()->after('current_value'),
            'start_date' => fn (Blueprint $table) => $table->date('start_date')->nullable()->after('unit'),
            'end_date' => fn (Blueprint $table) => $table->date('end_date')->nullable()->after('start_date'),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('active')->after('end_date'),
        ];

        foreach ($columns as $name => $addColumn) {
            if (! Schema::hasColumn('health_targets', $name)) {
                Schema::table('health_targets', $addColumn);
            }
        }

        if (Schema::hasColumn('health_targets', 'target_date')) {
            DB::table('health_targets')
                ->whereNull('end_date')
                ->whereNotNull('target_date')
                ->update(['end_date' => DB::raw('target_date')]);
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE health_targets MODIFY status ENUM('unstarted', 'active', 'achieved', 'failed', 'cancelled', 'completed') NOT NULL DEFAULT 'active'");
            DB::table('health_targets')->where('status', 'completed')->update(['status' => 'achieved']);
            DB::statement("ALTER TABLE health_targets MODIFY status ENUM('unstarted', 'active', 'achieved', 'failed', 'cancelled') NOT NULL DEFAULT 'active'");
        }
    }

    private function expandNotifications(): void
    {
        if (Schema::hasTable('notifications') && ! Schema::hasColumn('notifications', 'read_at')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->timestamp('read_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        Schema::table('patient_wellness_logs', function (Blueprint $table) {
            $table->dropColumn([
                'hydration_ml',
                'weight_kg',
                'blood_glucose_level',
                'mood_note',
                'exercise_minutes',
            ]);
        });

        Schema::table('health_targets', function (Blueprint $table) {
            $table->dropColumn([
                'target_title',
                'target_description',
                'current_value',
                'end_date',
            ]);
        });

        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'read_at')) {
            Schema::table('notifications', fn (Blueprint $table) => $table->dropColumn('read_at'));
        }
    }
};
