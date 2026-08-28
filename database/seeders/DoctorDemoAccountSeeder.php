<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DoctorDemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = User::updateOrCreate(
            ['email' => 'doctor@healthconnect.com'],
            [
                'name' => 'Dr. Sarah Lim',
                'password' => Hash::make('password123'),
                'role' => 'doctor',
                'is_available' => true,
            ],
        );

        $doctor->forceFill([
            'email_verified_at' => $doctor->email_verified_at ?? now(),
        ])->save();
    }
}
