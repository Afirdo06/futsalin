<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo lokal. Kata sandi akun demo sengaja sederhana:
 * JANGAN dijalankan di server publik tanpa mengganti kata sandinya.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->make(['name' => 'Admin Futsalin', 'email' => 'admin@futsalin.test', 'password' => 'password']);
        $admin->role = Role::Admin;
        $admin->save();

        User::factory()->create(['name' => 'Budi Pelanggan', 'email' => 'budi@futsalin.test', 'password' => 'password']);

        foreach ([
            ['Lapangan A (Sintetis)', 'Rumput sintetis, indoor', 120000],
            ['Lapangan B (Vinyl)', 'Lantai vinyl, indoor', 100000],
            ['Lapangan C (Outdoor)', 'Rumput sintetis, outdoor', 80000],
        ] as [$name, $description, $price]) {
            Court::create(['name' => $name, 'description' => $description, 'price_per_hour' => $price]);
        }
    }
}
