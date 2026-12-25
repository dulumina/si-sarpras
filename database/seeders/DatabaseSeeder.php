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
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'superadmin@localhost'],
            ['name' => 'Super Admin', 'password' => bcrypt('password'), 'email_verified_at' => now()],
        );

        // call RoleAndPermissionSeeder
        $this->call([
            RoleAndPermissionSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
