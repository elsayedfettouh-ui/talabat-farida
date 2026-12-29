<?php

namespace App\Admin;

use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Writes one line of the audit log for the signed-in admin account (docs/08-admin.md, part 5, D-107).
 * Called inside the same transaction as the action, so no action goes unlogged.
 */
final class Audit
{
    public const SUBJECTS = [Admin::class => 'staff', Merchant::class => 'merchant', Product::class => 'product', Category::class => 'category', Coupon::class => 'coupon', Order::class => 'order', SpecialRequest::class => 'request', Customer::class => 'customer'];

    /**
     * @param  Model|string|null  $subject  A merchant, product or category, or "setting".
     * @param  array<string, array{0: mixed, 1: mixed}>|null  $changes  label => [old, new]
     */
    public static function record(string $action, Model|string|null $subject = null, ?array $changes = null, ?string $reason = null): AdminLog
    {
        $adminId = Auth::guard('admin')->id() ?? throw new LogicException('No super admin signed in.');

        $log = new AdminLog([
            'action' => $action,
            'subject_type' => $subject instanceof Model ? self::SUBJECTS[$subject::class] : $subject,
            // An order or a special request is kept by its number, as the panel shows and links it (docs/06-orders.md, part 9).
            'subject_id' => $subject instanceof Order || $subject instanceof SpecialRequest ? $subject->number : ($subject instanceof Model ? $subject->getKey() : null),
            'changes' => $changes ?: null,
            'reason' => $reason,
        ]);
        $log->admin_id = $adminId;
        $log->save();

        return $log;
    }
}
