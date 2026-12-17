<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstWhere('email', 'admin@theuniqueisland.com');

        if ($admin) {
            return;
        }

        $password = Str::password(16, symbols: false);

        $admin = User::create([
            'name' => 'Site Admin',
            'email' => 'admin@theuniqueisland.com',
            'password' => $password,
            'must_change_password' => true,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('super_admin');

        $this->command?->warn("Admin created: admin@theuniqueisland.com / {$password}  (shown once; password change is forced on first login)");
    }
}
