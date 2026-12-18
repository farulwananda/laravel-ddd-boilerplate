<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Each module owns its seeders.
     */
    public function run(): void
    {
        $this->call([
            AuthSeeder::class,
            CatalogSeeder::class,
        ]);
    }
}
