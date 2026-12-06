<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('jalankita.admin');

        if (blank($admin['email']) || blank($admin['password'])) {
            throw new RuntimeException('Isi ADMIN_EMAIL dan ADMIN_PASSWORD di file .env terlebih dahulu.');
        }

        $user = User::firstOrNew(['email' => strtolower($admin['email'])]);
        $user->fill(['name' => $admin['name'], 'password' => $admin['password']]);
        $user->role = User::ROLE_ADMIN;
        $user->is_active = true;
        $user->save();
    }
}