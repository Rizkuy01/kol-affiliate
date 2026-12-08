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
        $this->call([
            RolePermissionSeeder::class,
            MasterDataSeeder::class,
        ]);

        if (! app()->environment('local')) {
            return;
        }

        $users = [
            ['Super Admin', 'superadmin@kol.test', 'superadmin'],
            ['Admin KOL', 'admin@kol.test', 'admin'],
            ['Finance', 'finance@kol.test', 'finance'],
            ['Management', 'management@kol.test', 'management'],
            // Sementara belum terhubung ke data talent; ditautkan saat modul Talent dibuat.
            ['Talent Uji', 'talent@kol.test', 'talent'],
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
