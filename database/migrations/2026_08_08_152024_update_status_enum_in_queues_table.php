<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE queues MODIFY COLUMN status ENUM('waiting', 'arrived', 'in_consultation', 'completed', 'skipped') DEFAULT 'waiting'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE queues MODIFY COLUMN status ENUM('waiting', 'in_consultation', 'completed', 'skipped') DEFAULT 'waiting'");
    }
};