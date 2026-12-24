<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class Userseeders extends Seeder
{
    /**
     * Membuat akun admin (1) dan user biasa (2).
     *
     * role_id TIDAK ada di $fillable (mencegah privilege escalation lewat register),
     * jadi diisi memakai forceFill(). Password di-hash otomatis oleh cast 'hashed'.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin FlipPlay',
                'email' => 'admin@gmail.com',
                'password' => 'password123',
                'role' => 'admin',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'user1@gmail.com',
                'password' => 'password123',
                'role' => 'user',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'user2@gmail.com',
                'password' => 'password123',
                'role' => 'user',
            ],
        ];

        foreach ($accounts as $account) {
            $roleId = Role::firstOrCreate(['name' => $account['role']])->id;
            $user = User::firstOrNew(['email' => $account['email']]);
            $user->forceFill([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => $account['password'],
                'role_id' => $roleId,
            ])->save();
        }
    }
}
