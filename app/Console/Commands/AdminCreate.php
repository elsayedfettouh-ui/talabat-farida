<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a super admin account (D-082, D-083). The password is typed hidden
 * in the terminal, so it never lands in code or files.
 */
class AdminCreate extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a super admin account (asks for name, email and password)';

    public function handle(): int
    {
        $name = trim((string) $this->ask('الاسم'));
        $email = mb_strtolower(trim((string) $this->ask('البريد الإلكتروني')));
        $password = (string) $this->secret('كلمة المرور');
        $confirm = (string) $this->secret('تأكيد كلمة المرور');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'name' => ['required', 'max:100'],
                'email' => ['required', 'email', 'max:191', Rule::unique('admins', 'email')],
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::createPrimary(['name' => $name, 'email' => $email, 'password' => $password]);
        $this->info("أُنشئ الحساب {$email}. سيُطلب تفعيل الرمز الثاني عند أول دخول من /login.");

        return self::SUCCESS;
    }
}
