<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $doctors = [
            [
                'name'       => 'Dr. John Smith',
                'email'      => 'john@healthconnect.com',
                'role'       => 'doctor',
                'department' => 'General Practice',
                'password'   => Hash::make('password123'),
                'email_verified_at' => now(),
            ],
            [
                'name'       => 'Dr. Jenny Lee',
                'email'      => 'jenny@healthconnect.com',
                'role'       => 'doctor',
                'department' => 'Dermatology',
                'password'   => Hash::make('password123'),
                'email_verified_at' => now(),
            ],
            [
                'name'       => 'Dr. Sarah Connor',
                'email'      => 'sarah@healthconnect.com',
                'role'       => 'doctor',
                'department' => 'Pediatrics',
                'password'   => Hash::make('password123'),
                'email_verified_at' => now(),
            ],
            [
                'name'       => 'Dr. Alan Wong',
                'email'      => 'alan@healthconnect.com',
                'role'       => 'doctor',
                'department' => 'Cardiology',
                'password'   => Hash::make('password123'),
                'email_verified_at' => now(),
            ],
        ];

        foreach ($doctors as $doctor) {
            User::updateOrCreate(['email' => $doctor['email']], $doctor);
        }
    }
}