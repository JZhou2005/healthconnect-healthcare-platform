<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_packages')) {
            return;
        }

        if (! Schema::hasTable('user_packages') && Schema::hasTable('package_subscriptions')) {
            Schema::create('user_packages', function (Blueprint $table) {
                $table->id('user_package_id');
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('package_id');
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 20)->default('active')->index();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('package_id')
                    ->references('package_id')
                    ->on('healthcare_packages')
                    ->cascadeOnDelete();
                $table->index(['patient_id', 'package_id']);
            });

            DB::statement(<<<'SQL'
                INSERT INTO user_packages (user_package_id, patient_id, package_id, start_date, end_date, status, created_at)
                SELECT ps.id,
                       ps.user_id,
                       ps.health_package_id,
                       ps.subscription_date,
                       DATE_ADD(ps.subscription_date, INTERVAL COALESCE(NULLIF(CAST(hp.duration AS UNSIGNED), 0), 30) DAY),
                       ps.status,
                       COALESCE(ps.created_at, CURRENT_TIMESTAMP)
                FROM package_subscriptions ps
                INNER JOIN healthcare_packages hp ON hp.package_id = ps.health_package_id
            SQL);

            Schema::drop('package_subscriptions');

            return;
        }

        if (! Schema::hasTable('user_packages')) {
            Schema::create('user_packages', function (Blueprint $table) {
                $table->id('user_package_id');
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('package_id');
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 20)->default('active')->index();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('package_id')
                    ->references('package_id')
                    ->on('healthcare_packages')
                    ->cascadeOnDelete();
                $table->index(['patient_id', 'package_id']);
            });

            return;
        }

        $renames = [
            'id' => 'user_package_id',
            'user_id' => 'patient_id',
            'health_package_id' => 'package_id',
            'subscription_date' => 'start_date',
        ];

        foreach ($renames as $oldName => $newName) {
            if (Schema::hasColumn('user_packages', $oldName) && ! Schema::hasColumn('user_packages', $newName)) {
                Schema::table('user_packages', fn (Blueprint $table) => $table->renameColumn($oldName, $newName));
            }
        }

        if (! Schema::hasColumn('user_packages', 'end_date')) {
            Schema::table('user_packages', fn (Blueprint $table) => $table->date('end_date')->nullable()->after('start_date'));
        }

        Schema::table('user_packages', function (Blueprint $table) {
            $table->index('status');
            $table->index(['patient_id', 'package_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_packages');
    }
};
