<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id('notification_id');
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('message');
                $table->string('type', 40)->default('system_announcement')->index();
                $table->string('status', 10)->default('unread')->index();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['user_id', 'status']);
            });

            return;
        }

        if (Schema::hasColumn('notifications', 'id') && ! Schema::hasColumn('notifications', 'notification_id')) {
            Schema::table('notifications', fn (Blueprint $table) => $table->renameColumn('id', 'notification_id'));
        }

        if (! Schema::hasColumn('notifications', 'status')) {
            Schema::table('notifications', fn (Blueprint $table) => $table->string('status', 10)->default('unread')->after('type'));
        }

        if (Schema::hasColumn('notifications', 'is_read')) {
            DB::table('notifications')->where('is_read', true)->update(['status' => 'read']);
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('type', 40)->default('system_announcement')->change();
            $table->index('type');
            $table->index('status');
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
