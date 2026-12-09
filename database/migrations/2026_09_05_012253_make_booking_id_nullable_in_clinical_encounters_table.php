<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('clinical_encounters', 'booking_id')) {
            Schema::table('clinical_encounters', function (Blueprint $table) {
                $table->foreignId('booking_id')
                    ->nullable()
                    ->constrained('appointment_bookings')
                    ->nullOnDelete();
            });

            return;
        }

        Schema::table('clinical_encounters', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        // Intentionally preserve the column and existing booking links.
        // This compatibility change has no automatic destructive rollback.
    }
};
