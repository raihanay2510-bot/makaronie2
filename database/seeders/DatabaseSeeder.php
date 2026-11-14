<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@makaronie.test']);
        $admin->forceFill([
            'name'     => 'Admin Makaronie',
            'password' => 'admin12345',
            'role'     => 'admin',
        ])->save();

        $this->call([
            ProductSeeder::class,
            CourierSeeder::class,
        ]);
    }
}