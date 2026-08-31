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

        // 1. Seed Test Patient Account

        $this->call(Member4ModuleSeeder::class);

        // 1. Create Patient Account FIRST

        User::updateOrCreate(
            ['email' => 'patient@test.com'],
            [
                'name'     => 'Jane Doe',
                'password' => Hash::make('password123'),
                'role'     => 'patient',
            ]
        );


        // 2. Call Dedicated Doctor Seeder
        $this->call([
            DoctorSeeder::class,
        ]);

        // 2. Create Doctor Account
        $doctor = User::updateOrCreate(
            ['email' => 'doctor@healthconnect.com'],
            [
                'name' => 'Dr. John Smith',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
            ]
        );

        // 3. Create Doctor Schedules
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        foreach ($days as $day) {
            Schedule::updateOrCreate(
                [
                    'doctor_id' => $doctor->id,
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
