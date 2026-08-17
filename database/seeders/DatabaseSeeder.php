<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Test Patient Account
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
    }
}