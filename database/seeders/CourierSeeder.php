<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        $couriers = [
            ['name' => 'JNE',     'base_cost' => 10000, 'cost_per_kg' => 5000],
            ['name' => 'J&T',     'base_cost' => 9000,  'cost_per_kg' => 4000],
            ['name' => 'SiCepat', 'base_cost' => 8000,  'cost_per_kg' => 4000],
        ];

        foreach ($couriers as $courier) {
            Courier::updateOrCreate(
                ['name' => $courier['name']],
                $courier + ['is_active' => true]
            );
        }
    }
}