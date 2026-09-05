<?php

namespace Database\Seeders;

use App\Models\HealthcarePackage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Member4ModuleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Set role to 'admin' (matching other members' seeders)
        $administrator = User::updateOrCreate(
            ['email' => 'admin@healthconnect.com'],
            [
                'name' => 'HealthConnect Administrator',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 2. Ensure "System Administrator" account also gets the 'admin' role
        User::where('name', 'System Administrator')->update([
            'role' => 'admin',
        ]);

        $packages = [
            [
                'package_name' => 'Basic Health Screening Package',
                'description' => 'A general screening package for routine health monitoring and early identification of common health risks.',
                'price' => 120.00,
                'duration' => 30,
            ],
            [
                'package_name' => 'Diabetes Monitoring Package',
                'description' => 'Regular monitoring support for patients who need to track diabetes-related health indicators.',
                'price' => 180.00,
                'duration' => 90,
            ],
            [
                'package_name' => 'Heart Health Package',
                'description' => 'A preventive care package focused on cardiovascular checks and heart-health guidance.',
                'price' => 240.00,
                'duration' => 60,
            ],
            [
                'package_name' => 'Wellness Consultation Package',
                'description' => 'A simple wellness programme with consultation support for healthy lifestyle planning.',
                'price' => 90.00,
                'duration' => 30,
            ],
        ];

        foreach ($packages as $package) {
            HealthcarePackage::updateOrCreate(
                ['package_name' => $package['package_name']],
                $package + [
                    'status' => 'active',
                    'created_by' => $administrator->id,
                ]
            );
        }
    }
}