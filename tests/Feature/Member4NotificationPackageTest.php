<?php

namespace Tests\Feature;

use App\Models\HealthcarePackage;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Member4NotificationPackageTest extends TestCase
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

        Schema::create('healthcare_packages', function (Blueprint $table) {
            $table->id('package_id');
            $table->string('package_name');
            $table->text('description');
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('duration');
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id('user_package_id');
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('package_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type', 40);
            $table->string('status', 10)->default('unread');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_packages');
        Schema::dropIfExists('healthcare_packages');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_patient_can_view_and_register_for_an_active_package(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $package = HealthcarePackage::create([
            'package_name' => 'Basic Health Screening Package',
            'description' => 'Routine health screening.',
            'price' => 120,
            'duration' => 30,
            'status' => 'active',
            'created_by' => $administrator->id,
        ]);

        $this->actingAs($patient)
            ->get(route('patient.packages.index'))
            ->assertOk()
            ->assertSee('Basic Health Screening Package');

        $this->actingAs($patient)
            ->post(route('patient.packages.register', $package))
            ->assertRedirect(route('patient.packages.index'));

        $this->assertDatabaseHas('user_packages', [
            'patient_id' => $patient->id,
            'package_id' => $package->package_id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'type' => 'package_confirmation',
            'status' => 'unread',
        ]);
    }

    public function test_patient_cannot_register_twice_for_the_same_active_package(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $package = HealthcarePackage::create([
            'package_name' => 'Heart Health Package',
            'description' => 'Heart-health support.',
            'price' => 240,
            'duration' => 60,
            'status' => 'active',
        ]);

        $this->actingAs($patient)->post(route('patient.packages.register', $package));
        $this->actingAs($patient)->post(route('patient.packages.register', $package));

        $this->assertDatabaseCount('user_packages', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_administrator_can_create_and_deactivate_a_package(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($administrator)
            ->post(route('admin.packages.store'), [
                'package_name' => 'Wellness Consultation Package',
                'description' => 'Consultation support for a healthier lifestyle.',
                'price' => 90,
                'duration' => 30,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = HealthcarePackage::where('package_name', 'Wellness Consultation Package')->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('admin.packages.deactivate', $package))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('healthcare_packages', [
            'package_id' => $package->package_id,
            'status' => 'cancelled',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'patient']))
            ->get(route('patient.packages.index'))
            ->assertOk()
            ->assertSee('Wellness Consultation Package')
            ->assertSee('Cancelled')
            ->assertSee('This package is currently unavailable.')
            ->assertSee('Selection unavailable');
    }

    public function test_package_observer_notifies_only_registered_patients_after_an_update(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        $registeredPatient = User::factory()->create(['role' => 'patient']);
        $otherPatient = User::factory()->create(['role' => 'patient']);
        $package = HealthcarePackage::create([
            'package_name' => 'Diabetes Monitoring Package',
            'description' => 'Initial package description.',
            'price' => 180,
            'duration' => 30,
            'status' => 'active',
            'created_by' => $administrator->id,
        ]);

        UserPackage::create([
            'patient_id' => $registeredPatient->id,
            'package_id' => $package->package_id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => 'active',
        ]);

        SystemNotification::query()->delete();
        $package->update(['description' => 'Updated package description.']);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $registeredPatient->id,
            'type' => 'package_update',
            'status' => 'unread',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $otherPatient->id,
            'type' => 'package_update',
        ]);
    }

    public function test_non_administrator_cannot_manage_packages(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($patient)
            ->get(route('admin.packages.index'))
            ->assertForbidden();
    }

    public function test_user_can_mark_only_their_own_notification_as_read(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);
        $anotherPatient = User::factory()->create(['role' => 'patient']);
        $notification = SystemNotification::create([
            'user_id' => $patient->id,
            'title' => 'Wellness log reminder',
            'message' => 'Remember to add today’s wellness log.',
            'type' => 'wellness_log_reminder',
            'status' => 'unread',
        ]);

        $this->actingAs($anotherPatient)
            ->patch(route('notifications.read', $notification))
            ->assertForbidden();

        $this->actingAs($patient)
            ->patch(route('notifications.read', $notification))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'notification_id' => $notification->notification_id,
            'status' => 'read',
        ]);
    }

    public function test_administrator_can_send_an_announcement_to_patients(): void
    {
        $administrator = User::factory()->create(['role' => 'administrator']);
        $patient = User::factory()->create(['role' => 'patient']);
        $doctor = User::factory()->create(['role' => 'doctor']);

        $this->actingAs($administrator)
            ->post(route('admin.announcements.store'), [
                'title' => 'Clinic notice',
                'message' => 'The clinic opens at 9:00 AM tomorrow.',
                'audience' => 'patient',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'title' => 'Clinic notice',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $doctor->id,
            'title' => 'Clinic notice',
        ]);
    }
}
