<?php

namespace App\Livewire\Merchant\Concerns;

use App\Enums\MerchantStatus;
use App\Http\Middleware\MerchantCan;
use App\Models\MerchantUser;
use Illuminate\Support\Facades\Auth;

/**
 * Every merchant panel button checks again on the server (docs/13-merchant.md, part 6):
 * the account is signed in, its store is approved, and it still has the permission.
 */
trait MerchantScreen
{
    /** @param  string|null  $need  "products", "store" or "primary". */
    protected function user(?string $need = null): MerchantUser
    {
        $user = Auth::guard('merchant')->user();
        abort_unless($user && ! $user->must_change_password && $user->merchant->status === MerchantStatus::Approved, 403);
        abort_unless($need === null || MerchantCan::allows($user, $need), 403);

        return $user;
    }
}
