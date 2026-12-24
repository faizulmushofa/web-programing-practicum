<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'user', 'description' => 'Penonton biasa: lihat katalog dan kelola bookmark sendiri'],
            ['name' => 'creator', 'description' => 'Kreator konten: kelola konten milik sendiri di Creator Studio'],
            ['name' => 'admin', 'description' => 'Administrator: akses penuh user, role, katalog, dan konten'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], ['description' => $role['description']]);
        }
    }
}
