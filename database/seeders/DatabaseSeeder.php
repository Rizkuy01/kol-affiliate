<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Database\Seeders\Support\DemoTheme;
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

        // Data demo: local, atau staging/server QA dengan DEMO_DATA=true. Production selalu menolak.
        if (! DemoTheme::allowed()) {
            return;
        }

        $users = [
            ['Super Admin', 'superadmin@kol.test', 'superadmin'],
            ['Admin KOL', 'admin@kol.test', 'admin'],
            ['Finance', 'finance@kol.test', 'finance'],
            ['Management', 'management@kol.test', 'management'],
            // Ditautkan ke talent "Nadia Kusuma" oleh TalentDemoSeeder.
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

        $this->call([TalentDemoSeeder::class, CampaignDemoSeeder::class, CollaborationDemoSeeder::class, ProductDemoSeeder::class, ShipmentDemoSeeder::class, ContentDemoSeeder::class, PaymentDemoSeeder::class]);

        // Data operasional ± 6 bulan agar dashboard dan daftar terasa hidup.
        $this->call(RealisticDemoSeeder::class);
    }
}
