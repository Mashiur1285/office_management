<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            JobSectorSeeder::class,
            SettingsSeeder::class,
            SubcategorySeeder::class,
            AirportSeeder::class,
            AirlineSeeder::class,
        ]);
    }
}
