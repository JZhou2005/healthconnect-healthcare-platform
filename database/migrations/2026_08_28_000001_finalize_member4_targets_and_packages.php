<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('health_targets') && Schema::hasColumn('health_targets', 'status')) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE health_targets MODIFY status ENUM('unstarted', 'active', 'achieved', 'completed', 'failed', 'cancelled') NOT NULL DEFAULT 'active'");
            }

            DB::table('health_targets')
                ->where('status', 'achieved')
                ->update(['status' => 'completed']);

            // Repair legacy walking rows where the intended step value was stored in the unit field.
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::table('health_targets')
                    ->where(function ($query) {
                        $query->where('target_category', 'steps')
                            ->orWhere(function ($query) {
                                $query->whereNull('target_category')->where('target_type', 'steps');
                            });
                    })
                    ->where('target_value', '<', 100)
                    ->whereRaw("unit REGEXP '^[0-9]+([.][0-9]+)?$'")
                    ->update([
                        'target_value' => DB::raw('CAST(unit AS DECIMAL(10,2))'),
                        'unit' => 'steps/day',
                    ]);
            }
        }

        if (Schema::hasTable('healthcare_packages') && Schema::hasColumn('healthcare_packages', 'status')) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE healthcare_packages MODIFY status ENUM('active', 'inactive', 'cancelled') NOT NULL DEFAULT 'active'");
            }

            DB::table('healthcare_packages')
                ->where('status', 'inactive')
                ->update(['status' => 'cancelled']);

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE healthcare_packages MODIFY status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active'");
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('healthcare_packages') && Schema::hasColumn('healthcare_packages', 'status')) {
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE healthcare_packages MODIFY status ENUM('active', 'inactive', 'cancelled') NOT NULL DEFAULT 'active'");
            }

            DB::table('healthcare_packages')
                ->where('status', 'cancelled')
                ->update(['status' => 'inactive']);

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE healthcare_packages MODIFY status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'");
            }
        }

        if (Schema::hasTable('health_targets') && Schema::hasColumn('health_targets', 'status')) {
            DB::table('health_targets')
                ->where('status', 'completed')
                ->update(['status' => 'achieved']);

            if (Schema::getConnection()->getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE health_targets MODIFY status ENUM('unstarted', 'active', 'achieved', 'failed', 'cancelled') NOT NULL DEFAULT 'active'");
            }
        }
    }
};
