<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,
            CategorySeeder::class,
            UserSeeder::class,
            CatalogueDemoSeeder::class,
        ]);
    }
}
