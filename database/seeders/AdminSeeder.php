<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Buat atau pastikan akun Admin default tersedia tanpa menghapus data yang ada.
     */
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();

        if (! $admin) {
            User::create([
                'name' => 'Admin BARANTAU',
                'username' => 'admin',
                'role' => 'admin',
                'is_active' => true,
                'no_hp' => '081200000001',
                'email' => 'admin@barantau.local',
                'no_hp_verified_at' => now(),
                'email_verified_at' => now(),
                'password' => Hash::make('AdminBarantau123!'),
                'bio' => 'Administrator platform BARANTAU.',
            ]);
        } else {
            $admin->forceFill([
                'role' => 'admin',
                'is_active' => true,
                'no_hp_verified_at' => $admin->no_hp_verified_at ?? now(),
            ])->save();
        }
    }
}
