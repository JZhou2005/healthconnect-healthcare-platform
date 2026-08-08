<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queues', function (Blueprint $table) {
            if (!Schema::hasColumn('queues', 'doctor_notes')) {
                $table->text('doctor_notes')->nullable()->after('status');
            }
            if (!Schema::hasColumn('queues', 'transfer_reason')) {
                $table->string('transfer_reason')->nullable()->after('doctor_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('queues', function (Blueprint $table) {
            $table->dropColumn(['doctor_notes', 'transfer_reason']);
        });
    }
};