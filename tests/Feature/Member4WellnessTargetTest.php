<?php

namespace Tests\Feature;

use App\Models\HealthTarget;
use App\Models\PatientWellnessLog;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Member4WellnessTargetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('role')->default('patient');
            $table->string('password');
            $table->boolean('is_available')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('patient_wellness_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('log_date');
            $table->unsignedInteger('hydration_ml')->nullable();
            $table->unsignedInteger('hydration_volume_ml')->nullable();
            $table->unsignedInteger('step_count')->nullable();
            $table->decimal('sleep_hours', 4, 2)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('blood_glucose_level', 6, 2)->nullable();
            $table->string('mood_note', 200)->nullable();
            $table->unsignedInteger('exercise_minutes')->nullable();
            $table->string('exercise_type', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('health_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('target_title', 50);
            $table->string('target_category', 30)->nullable();
            $table->string('target_description', 200)->nullable();
            $table->string('target_type', 40);
            $table->decimal('target_value', 10, 2);
            $table->decimal('current_value', 10, 2)->nullable();
            $table->string('unit', 30);
            $table->string('frequency', 20)->default('daily');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 50);
            $table->string('message', 200);
            $table->string('type', 40);
            $table->string('status', 10)->default('unread');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('health_targets');
        Schema::dropIfExists('patient_wellness_logs');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_patient_can_manage_their_daily_wellness_log(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.wellness.store'), [
            'log_date' => now()->toDateString(),
            'bottle_size_ml' => '500',
            'bottle_count' => 4,
            'step_count' => 8000,
            'sleep_hours' => 7.5,
            'exercise_minutes' => 30,
            'exercise_type' => 'Walking',
        ])->assertRedirect(route('patient.wellness.index'));

        $log = PatientWellnessLog::firstOrFail();
        $this->assertSame($patient->id, $log->user_id);

        $this->actingAs($patient)->put(route('patient.wellness.update', $log), [
            'log_date' => now()->toDateString(),
            'bottle_size_ml' => '500',
            'bottle_count' => 5,
            'step_count' => 9000,
            'sleep_hours' => 8,
            'exercise_minutes' => 45,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('patient_wellness_logs', [
            'id' => $log->id,
            'hydration_volume_ml' => 2500,
            'hydration_ml' => 2500,
        ]);

        $this->actingAs($patient)
            ->delete(route('patient.wellness.destroy', $log))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('patient_wellness_logs', 0);
    }

    public function test_patient_cannot_access_another_patients_wellness_log(): void
    {
        $owner = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $log = PatientWellnessLog::create([
            'user_id' => $owner->id,
            'log_date' => now()->toDateString(),
            'step_count' => 4000,
        ]);

        $this->actingAs($otherPatient)
            ->get(route('patient.wellness.edit', $log))
            ->assertForbidden();
    }

    public function test_target_observer_sends_progress_and_achievement_notifications(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.targets.store'), [
            'target_category' => 'steps',
            'target_steps' => 8000,
        ])->assertSessionHas('success');

        $target = HealthTarget::firstOrFail();
        $this->assertSame('Walking', $target->target_title);
        $this->assertSame('steps/day', $target->unit);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'type' => 'target_progress_update',
        ]);

        $this->actingAs($patient)->post(route('patient.wellness.store'), [
            'log_date' => now()->toDateString(),
            'step_count' => 8000,
            'exercise_minutes' => 45,
            'exercise_type' => 'Walking',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('health_targets', ['id' => $target->id, 'status' => 'completed']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'title' => 'Step Goal Achieved',
            'message' => 'Congratulations! You completed your daily walking goal.',
            'type' => 'target_achieved',
        ]);
    }

    public function test_bottle_inputs_calculate_and_complete_a_hydration_goal(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.targets.store'), [
            'target_category' => 'hydration',
            'bottle_size_ml' => '500',
            'daily_bottle_count' => 5,
        ])->assertSessionHas('success');

        $target = HealthTarget::firstOrFail();
        $this->assertSame('Drink More Water', $target->target_title);
        $this->assertSame('ml/day', $target->unit);
        $this->assertSame('2500.00', $target->target_value);

        $this->actingAs($patient)->post(route('patient.wellness.store'), [
            'log_date' => now()->toDateString(),
            'bottle_size_ml' => '500',
            'bottle_count' => 5,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('health_targets', [
            'id' => $target->id,
            'current_value' => 2500,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'title' => 'Daily Hydration Goal Completed',
            'message' => 'Congratulations! You have reached your 2.5L hydration target today.',
            'type' => 'target_achieved',
        ]);

        $this->actingAs($patient)
            ->get(route('patient.targets.index'))
            ->assertOk()
            ->assertSee('Daily Goal')
            ->assertSeeText("Today's Progress", false)
            ->assertSee('2.5 L')
            ->assertSee('100%')
            ->assertSee('Completed');
    }

    public function test_custom_bottle_size_is_converted_to_millilitres(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.targets.store'), [
            'target_category' => 'hydration',
            'bottle_size_ml' => 'custom',
            'custom_bottle_size_ml' => 600,
            'daily_bottle_count' => 4,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('health_targets', [
            'user_id' => $patient->id,
            'target_category' => 'hydration',
            'target_value' => 2400,
            'unit' => 'ml/day',
        ]);
    }

    public function test_patient_can_create_a_sleep_goal(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.targets.store'), [
            'target_category' => 'sleep',
            'target_sleep_hours' => 8,
        ])->assertRedirect(route('patient.targets.index'))
            ->assertSessionHas('success', 'Your daily goal has been created successfully.');

        $this->assertDatabaseHas('health_targets', [
            'user_id' => $patient->id,
            'target_title' => 'Improve Sleep',
            'target_category' => 'sleep',
            'target_type' => 'sleep',
            'target_value' => 8,
            'unit' => 'hours/day',
        ]);
    }

    public function test_category_specific_target_fields_are_required(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)->post(route('patient.targets.store'), [
            'target_category' => 'hydration',
            'bottle_size_ml' => '500',
        ])->assertSessionHasErrors('daily_bottle_count');

        $this->assertDatabaseCount('health_targets', 0);
    }

    public function test_patient_cannot_view_another_patients_target(): void
    {
        $owner = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $target = HealthTarget::create([
            'user_id' => $owner->id,
            'target_title' => 'Drink more water',
            'target_category' => 'hydration',
            'target_type' => 'hydration',
            'target_value' => 2000,
            'current_value' => 500,
            'unit' => 'ml',
            'frequency' => 'daily',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($otherPatient)
            ->get(route('patient.targets.show', $target))
            ->assertForbidden();
    }

    public function test_notification_list_hides_message_and_detail_marks_it_as_read(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $notification = SystemNotification::create([
            'user_id' => $patient->id,
            'title' => 'Target progress updated',
            'message' => 'This full message belongs on the details page only.',
            'type' => 'target_progress_update',
            'status' => 'unread',
        ]);

        $this->actingAs($patient)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Target progress updated')
            ->assertDontSee('This full message belongs on the details page only.');

        $this->actingAs($patient)
            ->get(route('notifications.show', $notification))
            ->assertOk()
            ->assertSee('This full message belongs on the details page only.');

        $this->assertDatabaseHas('notifications', [
            'notification_id' => $notification->notification_id,
            'status' => 'read',
        ]);
        $this->assertNotNull($notification->fresh()->read_at);
    }
}
