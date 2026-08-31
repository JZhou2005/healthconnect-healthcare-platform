<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Doctor fields
            if (!Schema::hasColumn('users', 'room_number')) {
                $table->string('room_number')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'specialization')) {
                $table->string('specialization')->nullable()->after('room_number');
            }
            if (!Schema::hasColumn('users', 'max_daily_patients')) {
                $table->integer('max_daily_patients')->nullable()->default(30)->after('specialization');
            }
            if (!Schema::hasColumn('users', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('max_daily_patients');
            }

            // Patient fields
            if (!Schema::hasColumn('users', 'ic_number')) {
                $table->string('ic_number')->nullable()->after('is_available');
            }
            if (!Schema::hasColumn('users', 'phone_number')) {
                $table->string('phone_number')->nullable()->after('ic_number');
            }
            if (!Schema::hasColumn('users', 'emergency_contact')) {
                $table->string('emergency_contact')->nullable()->after('phone_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'room_number',
                'specialization',
                'max_daily_patients',
                'is_available',
                'ic_number',
                'phone_number',
                'emergency_contact',
            ]);
        });
    }
};