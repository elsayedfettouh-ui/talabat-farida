<?php

namespace App\Admin;

use App\Enums\MerchantStatus;
use App\Models\Merchant;

/**
 * The owner's own store "طلبات فريدة": the one merchant row with is_owner (D-052).
 * Created on first use when the database has no demo data.
 */
final class OwnerStore
{
    public static function get(): Merchant
    {
        $owner = Merchant::query()->where('is_owner', true)->first();
        if ($owner) {
            return $owner;
        }

        $owner = new Merchant(['trade_name' => 'طلبات فريدة', 'contact_name' => 'طلبات فريدة', 'phone' => '', 'email' => '']);
        $owner->forceFill(['status' => MerchantStatus::Approved, 'approved_at' => now(), 'is_owner' => true])->save();

        return $owner;
    }
}
