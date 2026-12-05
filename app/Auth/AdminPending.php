<?php

namespace App\Auth;

use App\Models\Admin;

/**
 * The admin who passed the password step and still owes the second step
 * (docs/12-accounts.md, part 6). Kept in the session for 10 minutes.
 */
final class AdminPending
{
    private const KEY = 'admin.pending';

    private const MINUTES = 10;

    public static function put(Admin $admin): void
    {
        session()->put(self::KEY, ['id' => $admin->id, 'at' => now()->getTimestamp()]);
    }

    public static function get(): ?Admin
    {
        $pending = session(self::KEY);
        if (! $pending || now()->getTimestamp() - $pending['at'] > self::MINUTES * 60) {
            return null;
        }

        return Admin::find($pending['id']);
    }

    public static function forget(): void
    {
        session()->forget([self::KEY, 'admin.setup_secret']);
    }
}
