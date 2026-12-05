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
        // Demo merchants for the admin panel, on local only (docs/08-admin.md, part 8).
        if (app()->environment('local')) {
            $this->call(DemoMerchantsSeeder::class);
            // Demo orders in every state (docs/06-orders.md, part 13).
            $this->call(DemoOrdersSeeder::class);
        }
    }
}
