<?php

namespace App\Notifications;

use App\Enums\AdminPermission;
use App\Enums\MerchantPermission;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * In-site notifications (docs/15-pre-launch.md, part 9, D-247, D-249 to D-254, D-256).
 * One row per account. The row keeps the lang key and its values, not the text, so a text
 * changed later shows in old rows too. Rows are written right away, not queued, so they show
 * while the queue worker is down; a failure is logged and never stops the action.
 */
final class Inbox
{
    public const TYPE = 'inbox';

    public const MENU = 8;

    public const PER_PAGE = 20;

    public const KEEP_DAYS = 30;

    /** For a merchant row: the primary account only (decisions on the store itself). */
    public const PRIMARY = 'primary';

    /** Area of the site => its guard. */
    public const AREAS = ['admin' => 'admin', 'merchant' => 'merchant', 'account' => 'customer'];

    /**
     * The super admin and the staff with the permission; without one, the super admin only
     * (docs/08-admin.md, part 6.1, D-509). $key is a full lang key.
     */
    public function admins(string $key, array $params, string $url, ?AdminPermission $permission = null): void
    {
        $admins = Admin::query()->get(['id', 'is_primary', 'permissions'])
            ->filter(fn (Admin $a) => $a->is_primary || ($permission && $a->allows($permission)));
        $this->write($admins, $key, $params, $url, $permission?->value);
    }

    /** The store's accounts that may see it (D-254): staff by permission, the primary account always. */
    public function merchant(Merchant $merchant, string $key, array $params, string $url, string $permission): void
    {
        $users = MerchantUser::query()->where('merchant_id', $merchant->id)->get()
            ->filter(fn (MerchantUser $u) => $u->is_primary || ($permission !== self::PRIMARY && $u->allows(MerchantPermission::from($permission))));
        $this->write($users, $key, $params, $url, $permission);
    }

    /** A decision on the store or its products, next to the email of the same name (orders.notify.merchant). */
    public function merchantDecision(Merchant $merchant, string $event, array $params = [], ?int $product = null): void
    {
        [$url, $permission] = match (true) {
            in_array($event, ['approved', 'reactivated'], true) => [route('merchant.home', absolute: false), self::PRIMARY],
            in_array($event, ['rejected', 'suspended'], true) => [route('merchant.status', absolute: false), self::PRIMARY],
            str_starts_with($event, 'change_') => [route('merchant.store', absolute: false), MerchantPermission::Store->value],
            default => [route('merchant.products.show', $product, absolute: false), MerchantPermission::Products->value],
        };
        $key = $event === 'product_reactivated' ? 'notifications.merchant.product_reactivated' : 'orders.notify.merchant.'.$event.'.title';
        $this->merchant($merchant, $key, $params, $url, $permission);
    }

    /** A signed-in buyer's order (D-249). Guests have no account, so no rows. */
    public function customer(?int $customerId, string $key, array $params, string $url): void
    {
        $this->write(Customer::query()->whereKey($customerId)->get(['id']), $key, $params, $url, null);
    }

    /** The rows this account may see, newest first. A staff account sees only its permissions now (D-254). */
    public static function of(Model $user): Builder
    {
        $query = DatabaseNotification::query()
            ->where('type', self::TYPE)
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey());
        if (($user instanceof MerchantUser || $user instanceof Admin) && ! $user->is_primary) {
            $query->whereIn('permission', $user->permissions ?? []);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /** The signed-in account of an area, or null. */
    public static function user(string $area): ?Model
    {
        $guard = self::AREAS[$area] ?? null;

        $user = $guard ? Auth::guard($guard)->user() : null;

        // A suspended staff account, or one with a first password, sees nothing yet (D-509).
        return $user instanceof Admin && ! $user->ready() ? null : $user;
    }

    public static function text(DatabaseNotification $notification): string
    {
        return __($notification->data['key'], $notification->data['params'] ?? []);
    }

    public static function readAll(Model $user): void
    {
        self::of($user)->whereNull('read_at')->update(['read_at' => now()]);
    }

    /** Every row of an account, read or not: a deleted staff account or an erased buyer (part 9.6, 9.7). */
    public static function forget(Model $user): void
    {
        DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->delete();
    }

    /** Rows older than 30 days, read or not (D-253). @return int How many were deleted. */
    public static function prune(): int
    {
        return DatabaseNotification::query()->where('type', self::TYPE)->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    /** "9+" above nine (part 9.3). */
    public static function badge(int $count): string
    {
        return $count > 9 ? '9+' : (string) $count;
    }

    /** @param  iterable<Model>  $to */
    private function write(iterable $to, string $key, array $params, string $url, ?string $permission): void
    {
        try {
            $now = now();
            foreach ($to as $user) {
                DatabaseNotification::query()->forceCreate([
                    'id' => (string) Str::uuid7(),
                    'type' => self::TYPE,
                    'notifiable_type' => $user->getMorphClass(),
                    'notifiable_id' => $user->getKey(),
                    'permission' => $permission,
                    'data' => ['key' => $key, 'params' => $params, 'url' => $url],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        } catch (Throwable $e) {
            Log::error('Notification not saved: '.$e->getMessage());
        }
    }
}
