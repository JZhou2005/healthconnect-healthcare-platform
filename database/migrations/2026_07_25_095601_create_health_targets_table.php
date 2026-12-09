<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('health_targets', function (Blueprint $table) {

        $table->id();

        $table->foreignId('user_id')
          ->constrained()
          ->cascadeOnDelete();

        $table->string('target_title');
        $table->text('target_description')->nullable();

        $table->string('target_category');
        $table->string('target_type');

        $table->integer('target_value');

        $table->string('unit');

        $table->string('frequency');

        $table->float('current_value')->default(0);

        $table->date('start_date');
        $table->date('end_date');

        $table->string('status')->default('active');

        $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_targets');
    }
};
