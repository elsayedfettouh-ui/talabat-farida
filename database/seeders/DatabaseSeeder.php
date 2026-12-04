<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo data is for local and tests only, never staging or production. */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoCatalogSeeder::class);
        }
    }
}
