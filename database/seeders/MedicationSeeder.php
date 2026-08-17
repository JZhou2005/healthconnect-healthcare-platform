<?php

namespace Database\Seeders;

use App\Models\Medication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicationSeeder extends Seeder
{
    public function run(): void
    {

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Medication::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        Medication::create(['name' => 'Amoxicillin', 'dosage_unit' => '500mg Capsule', 'stock_quantity' => 150, 'description' => 'Antibiotic for bacterial infections']);
        Medication::create(['name' => 'Paracetamol', 'dosage_unit' => '500mg Tablet', 'stock_quantity' => 300, 'description' => 'Pain reliever and fever reducer']);
        Medication::create(['name' => 'Ibuprofen', 'dosage_unit' => '200mg Tablet', 'stock_quantity' => 200, 'description' => 'Anti-inflammatory painkiller']);
        Medication::create(['name' => 'Metformin', 'dosage_unit' => '850mg Tablet', 'stock_quantity' => 100, 'description' => 'Medication for type 2 diabetes']);
        Medication::create(['name' => 'Loratadine', 'dosage_unit' => '10mg Tablet', 'stock_quantity' => 80, 'description' => 'Antihistamine for allergies']);
    }
}