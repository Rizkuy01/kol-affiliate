<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        if (! app()->environment('local')) {
            return;
        }

        $users = [
            ['Super Admin', 'superadmin@kol.test', 'superadmin'],
            ['Admin KOL', 'admin@kol.test', 'admin'],
            ['Finance', 'finance@kol.test', 'finance'],
            ['Management', 'management@kol.test', 'management'],
        ];

        foreach ($users as [$name, $email, $role]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            )->syncRoles([$role]);
        }
    }
}
