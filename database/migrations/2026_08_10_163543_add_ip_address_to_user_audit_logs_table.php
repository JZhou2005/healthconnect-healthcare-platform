<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('user_audit_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_audit_logs', function (Blueprint $table) {
            $table->dropColumn('ip_address');
        });
    }
};