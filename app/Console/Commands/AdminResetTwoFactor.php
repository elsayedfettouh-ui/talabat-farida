<?php

namespace App\Console\Commands;

use App\Auth\TwoFactor;
use App\Models\Admin;
use Illuminate\Console\Command;

/** Turns off the second step for a super admin who lost the phone and the recovery codes (D-084). */
class AdminResetTwoFactor extends Command
{
    protected $signature = 'admin:reset-2fa {email}';

    protected $description = 'Turn off two-factor for a super admin; the next sign-in sets it up again';

    public function handle(TwoFactor $twoFactor): int
    {
        $admin = Admin::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $admin) {
            $this->error('لا يوجد حساب إدارة بهذا البريد الإلكتروني.');

            return self::FAILURE;
        }

        $twoFactor->disable($admin);
        $this->info('أُلغي الرمز الثاني. سيُطلب تفعيله مرة أخرى عند أول دخول.');

        return self::SUCCESS;
    }
}
