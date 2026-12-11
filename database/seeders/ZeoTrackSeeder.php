<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ZeoliteModule;
use App\Models\CalibrationOffset;

class ZeoTrackSeeder extends Seeder
{
    public function run(): void
    {
        ZeoliteModule::firstOrCreate(
            ['module_code' => 'ZM-001'],
            [
                'zeolite_type' => '13X',
                'initial_mass_g' => 500,
                'status' => 'available',
                'notes' => 'Simulated Zeolite 13X adsorption module.',
            ]
        );

        ZeoliteModule::firstOrCreate(
            ['module_code' => 'ZM-002'],
            [
                'zeolite_type' => '5A',
                'initial_mass_g' => 500,
                'status' => 'available',
                'notes' => 'Simulated Zeolite 5A adsorption module.',
            ]
        );

        CalibrationOffset::firstOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'inlet',
            ],
            [
                'slope' => 1.0,
                'intercept' => 0.0,
            ]
        );

        CalibrationOffset::firstOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'outlet',
            ],
            [
                'slope' => 1.0,
                'intercept' => 0.0,
            ]
        );
    }
}