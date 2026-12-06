<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data is for local, tests and staging, never production. Staging is a separate
     * server and database, so the demo data never reaches production (D-166, docs/11-deployment.md, part 2).
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing', 'staging'])) {
            $this->call(DemoCatalogSeeder::class);
        }
        // Demo merchants for the admin panel (docs/08-admin.md, part 8).
        if (app()->environment(['local', 'staging'])) {
            $this->call(DemoMerchantsSeeder::class);
            // Demo orders in every state (docs/06-orders.md, part 13).
            $this->call(DemoOrdersSeeder::class);
            // A super admin from .env, when its values are there (docs/12-accounts.md, part 6).
            $this->call(AdminSeeder::class);
        }
    }
}
