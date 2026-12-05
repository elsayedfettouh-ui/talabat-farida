<?php

namespace App\Admin;

use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * Writes one line of the audit log for the signed-in super admin (docs/08-admin.md, part 5, D-107).
 * Called inside the same transaction as the action, so no action goes unlogged.
 */
final class Audit
{
    public const SUBJECTS = [Merchant::class => 'merchant', Product::class => 'product', Category::class => 'category'];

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
            'subject_id' => $subject instanceof Model ? $subject->getKey() : null,
            'changes' => $changes ?: null,
            'reason' => $reason,
        ]);
        $log->admin_id = $adminId;
        $log->save();

        return $log;
    }
}
