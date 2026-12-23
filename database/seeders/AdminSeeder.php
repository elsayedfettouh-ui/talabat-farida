<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * A super admin from SEED_ADMIN_NAME, SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD in .env, on local
 * and staging only (docs/12-accounts.md, part 6). The password is never written in code or docs.
 * Production keeps using `php artisan admin:create`. Same rules as that command; an email that
 * already has an account is left as it is.
 *
 * Run: php artisan db:seed --class=AdminSeeder
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'staging', 'testing'])) {
            $this->command?->error('AdminSeeder يشتغل على local و staging بس. على production: php artisan admin:create');

            return;
        }

        $name = trim((string) config('auth.seed_admin.name'));
        $email = mb_strtolower(trim((string) config('auth.seed_admin.email')));
        $password = (string) config('auth.seed_admin.password');
        if ($email === '' && $password === '') {
            $this->command?->info('ما فيه حساب أدمن في .env (SEED_ADMIN_EMAIL و SEED_ADMIN_PASSWORD)، فما انضاف شي.');

            return;
        }

        if (Admin::query()->where('email', $email)->exists()) {
            $this->command?->info("الحساب {$email} موجود، وما تغير.");

            return;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'max:100'],
                'email' => ['required', 'email', 'max:191'],
                'password' => ['required', Password::min(8)->letters()->numbers()],
            ],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->command?->error($error);
            }

            return;
        }

        Admin::createPrimary(['name' => $name, 'email' => $email, 'password' => $password]);
        $this->command?->info("انشأ حساب الأدمن {$email}. أول دخول من /admin/login يطلب تفعيل الرمز الثاني.");
    }
}
