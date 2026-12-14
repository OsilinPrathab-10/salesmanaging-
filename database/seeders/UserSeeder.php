<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = 'admin@leadapp.com';
        $admin = User::where('email', $email)->first();
        if (!$admin) {
            $password = config('app.seed_admin_password');
            if (!$password) {
                $this->command?->warn('Set SEED_ADMIN_PASSWORD to create the default admin account.');
                return;
            }

            $admin = User::create([
                'email' => $email,
                'name' => 'Admin User',
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
        $admin->syncRoles(['Admin']);
    }
}
