<?php

namespace Database\Seeders;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Call external module seeders
        $this->call([
            Member4ModuleSeeder::class,
            DoctorSeeder::class,
            MedicationSeeder::class,
        ]);

        // 1. Create Patient Account
        User::updateOrCreate(
            ['email' => 'patient@test.com'],
            [
                'name'              => 'Jane Doe',
                'password'          => Hash::make('password123'),
                'role'              => 'patient',
                'email_verified_at' => now(),
            ]
        );

        // 2. Create Primary Doctor Account
        User::updateOrCreate(
            ['email' => 'john@healthconnect.com'],
            [
                'name'              => 'Dr. John Smith',
                'password'          => Hash::make('password123'),
                'role'              => 'doctor',
                'specialization'    => 'General Practice',
                'email_verified_at' => now(),
            ]
        );

        // 2a. Create 3 additional doctor accounts
        User::updateOrCreate(
            ['email' => 'jenny@healthconnect.com'],
            [
                'name'              => 'Dr. Jenny Lee',
                'password'          => Hash::make('password123'),
                'role'              => 'doctor',
                'specialization'    => 'Dermatology',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'sarah@healthconnect.com'],
            [
                'name'              => 'Dr. Sarah Connor',
                'password'          => Hash::make('password123'),
                'role'              => 'doctor',
                'specialization'    => 'Pediatrics',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'alan@healthconnect.com'],
            [
                'name'              => 'Dr. Alan Wong',
                'password'          => Hash::make('password123'),
                'role'              => 'doctor',
                'specialization'    => 'Cardiology',
                'email_verified_at' => now(),
            ]
        );

        // 2b. System Administrator Account (Set role directly to 'admin')
        User::updateOrCreate(
            ['email' => 'admin@healthconnect.com'],
            [
                'name'              => 'System Administrator',
                'password'          => Hash::make('password123'),
                'role'              => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 3. Create Doctor Schedules for ALL doctors (Mon-Fri, 9am-5pm)
        $allDoctors = User::where('role', 'doctor')->get();
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        foreach ($allDoctors as $doc) {
            foreach ($days as $day) {
                Schedule::updateOrCreate(
                    [
                        'doctor_id'   => $doc->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'start_time'   => '09:00:00',
                        'end_time'     => '17:00:00',
                        'is_available' => true,
                    ]
                );
            }
        }
    }
}