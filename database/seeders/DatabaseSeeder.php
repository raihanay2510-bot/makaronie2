<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin. Aman dijalankan berulang: kalau emailnya sudah ada, datanya diperbarui, bukan digandakan.
        $admin = User::firstOrNew(['email' => 'makaronieadmin@gmail.com']);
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