<?php

namespace Tests;

use App\Auth\EmailCodes;
use App\Support\Currency;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Every test starts from fresh tables with the demo catalog (docs/03-database.md),
 * and every phone code is "1234".
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected $seeder = DemoCatalogSeeder::class;

    protected function setUp(): void
    {
        Currency::forget();
        parent::setUp();
        EmailCodes::generateUsing(fn () => '1234');
    }

    protected function tearDown(): void
    {
        EmailCodes::generateUsing(null);
        Currency::forget();
        parent::tearDown();
    }
}
