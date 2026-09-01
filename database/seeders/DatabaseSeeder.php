<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Schedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Patient Account FIRST
        User::updateOrCreate(
            ['email' => 'patient@healthconnect.com'],
            [
                'name' => 'Jane Doe',
                'password' => Hash::make('password123'),
                'role' => 'patient',
                'email_verified_at' => now(),
            ]
        );

        // 2. Create Doctor Account
        $doctor = User::updateOrCreate(
            ['email' => 'doctor@healthconnect.com'],
            [
                'name' => 'Dr. John Smith',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'General Practice',
                'email_verified_at' => now(),
            ]
        );

        // 2a. Create 3 additional doctor accounts, each in a different department
        User::updateOrCreate(
            ['email' => 'dr.jennylee@healthconnect.com'],
            [
                'name' => 'Dr. Jenny Lee',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'Dermatology',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'dr.sarahconnor@healthconnect.com'],
            [
                'name' => 'Dr. Sarah Connor',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'Pediatrics',
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'dr.alanwong@healthconnect.com'],
            [
                'name' => 'Dr. Alan Wong',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'specialization' => 'Cardiology',
                'email_verified_at' => now(),
            ]
        );

        // 2b. Create Front Desk Staff Account
        User::updateOrCreate(
            ['email' => 'staff@healthconnect.com'],
            [
                'name' => 'Front Desk Staff',
                'password' => Hash::make('password123'),
                'role' => 'staff',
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
                        'doctor_id' => $doc->id,
                        'day_of_week' => $day,
                    ],
                    [
                        'start_time' => '09:00:00',
                        'end_time' => '17:00:00',
                        'is_available' => true,
                    ]
                );
            }
        }
    }
}