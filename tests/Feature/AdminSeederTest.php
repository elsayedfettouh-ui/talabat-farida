<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** A super admin from .env on local and staging (docs/12-accounts.md, part 6). */
class AdminSeederTest extends TestCase
{
    private function seedAdmin(array $values): void
    {
        config(['auth.seed_admin' => $values + ['name' => 'المدير', 'email' => null, 'password' => null]]);
        (new AdminSeeder)->run();
    }

    public function test_it_makes_the_admin_from_env(): void
    {
        $this->app['env'] = 'local';
        $this->seedAdmin(['name' => 'المدير', 'email' => ' Boss@Example.test ', 'password' => 'secret123']);

        $admin = Admin::query()->sole();
        $this->assertSame('boss@example.test', $admin->email);
        $this->assertSame('المدير', $admin->name);
        $this->assertTrue(Hash::check('secret123', $admin->password));
        $this->assertFalse($admin->hasTwoFactor());
    }

    public function test_an_existing_admin_is_left_as_it_is(): void
    {
        $this->app['env'] = 'local';
        $this->seedAdmin(['email' => 'boss@example.test', 'password' => 'secret123']);
        $this->seedAdmin(['email' => 'boss@example.test', 'password' => 'other4567']);

        $this->assertSame(1, Admin::query()->count());
        $this->assertTrue(Hash::check('secret123', Admin::query()->sole()->password));
    }

    public function test_empty_values_add_nothing(): void
    {
        $this->app['env'] = 'local';
        $this->seedAdmin([]);

        $this->assertSame(0, Admin::query()->count());
    }

    public function test_a_weak_password_or_bad_email_is_refused(): void
    {
        $this->app['env'] = 'local';
        $this->seedAdmin(['email' => 'boss@example.test', 'password' => 'short1']);
        $this->seedAdmin(['email' => 'boss@example.test', 'password' => 'onlyletters']);
        $this->seedAdmin(['email' => 'not-an-email', 'password' => 'secret123']);

        $this->assertSame(0, Admin::query()->count());
    }

    public function test_production_is_refused(): void
    {
        $this->app['env'] = 'production';
        $this->seedAdmin(['email' => 'boss@example.test', 'password' => 'secret123']);

        $this->assertSame(0, Admin::query()->count());
    }
}
