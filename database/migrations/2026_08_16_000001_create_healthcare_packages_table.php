<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('healthcare_packages') && Schema::hasTable('health_packages')) {
            Schema::rename('health_packages', 'healthcare_packages');
        }

        if (! Schema::hasTable('healthcare_packages')) {
            Schema::create('healthcare_packages', function (Blueprint $table) {
                $table->id('package_id');
                $table->string('package_name');
                $table->text('description');
                $table->decimal('price', 10, 2)->default(0);
                $table->unsignedInteger('duration')->comment('Package duration in days');
                $table->string('status', 20)->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            return;
        }

        if (Schema::hasColumn('healthcare_packages', 'id') && ! Schema::hasColumn('healthcare_packages', 'package_id')) {
            Schema::table('healthcare_packages', fn (Blueprint $table) => $table->renameColumn('id', 'package_id'));
        }

        if (Schema::hasColumn('healthcare_packages', 'name') && ! Schema::hasColumn('healthcare_packages', 'package_name')) {
            Schema::table('healthcare_packages', fn (Blueprint $table) => $table->renameColumn('name', 'package_name'));
        }

        if (! Schema::hasColumn('healthcare_packages', 'created_by')) {
            Schema::table('healthcare_packages', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('healthcare_packages', 'duration')) {
            Schema::table('healthcare_packages', function (Blueprint $table) {
                $table->unsignedInteger('duration')->nullable(false)->comment('Package duration in days')->change();
            });
        }

        Schema::table('healthcare_packages', function (Blueprint $table) {
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('healthcare_packages');
    }
};
