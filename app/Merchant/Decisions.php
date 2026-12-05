<?php

namespace App\Merchant;

use App\Enums\MerchantPermission;
use App\Models\AdminLog;
use App\Models\MerchantUser;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The latest super admin decisions on a merchant, for its home page (docs/13-merchant.md,
 * part 3.1, D-112). Read from the audit log, without the admin's name. Staff see only
 * what their permissions cover.
 */
final class Decisions
{
    public const PRODUCT_ACTIONS = [
        'product.approve', 'product.reject', 'product.suspend', 'product.reactivate',
        'revision.approve', 'revision.reject', 'product.update', 'product.commission',
    ];

    public const STORE_ACTIONS = ['merchant.change_approve', 'merchant.change_reject'];

    /** @return Collection<int, array{at: Carbon, text: string}> */
    public static function latest(MerchantUser $user, int $limit = 10): Collection
    {
        $merchantId = $user->merchant_id;
        $products = $user->allows(MerchantPermission::Products);
        $store = $user->allows(MerchantPermission::Store);
        if (! $products && ! $store) {
            return collect();
        }

        $logs = AdminLog::query()
            ->where(function ($q) use ($merchantId, $products, $store) {
                if ($products) {
                    $q->orWhere(fn ($q) => $q->where('subject_type', 'product')->whereIn('action', self::PRODUCT_ACTIONS)
                        ->whereIn('subject_id', Product::withTrashed()->where('merchant_id', $merchantId)->select('id')));
                }
                if ($store) {
                    $q->orWhere(fn ($q) => $q->where('subject_type', 'merchant')->where('subject_id', $merchantId)->whereIn('action', self::STORE_ACTIONS));
                }
            })
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit($limit)
            ->get();

        $names = Product::withTrashed()->whereIn('id', $logs->where('subject_type', 'product')->pluck('subject_id'))->pluck('name', 'id');

        return $logs->map(fn (AdminLog $log) => [
            'at' => $log->created_at,
            'text' => self::text($log, $names[$log->subject_id] ?? ''),
        ]);
    }

    private static function text(AdminLog $log, string $name): string
    {
        $commission = $log->changes[__('admin.commission')][1] ?? null;
        $text = __('merchant.decisions.'.$log->action, ['name' => $name, 'commission' => $commission]);

        return $log->reason ? $text.': '.$log->reason : $text;
    }
}
