<?php

namespace App\Orders;

use App\Admin\StaleState;
use App\Enums\AdminPermission;
use App\Enums\MerchantOrderStatus as S;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductRating;
use App\Notifications\Inbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Buyers' product ratings (docs/15-pre-launch.md, part 30, D-461 to D-464): one per line of a
 * delivered shipment, by whoever can open the order. Shown with the buyer's first name, once the
 * super admin approves it; never with the merchant's name.
 */
final class Ratings
{
    public function __construct(private readonly Inbox $inbox) {}

    /** The line's shipment was delivered, the product still exists, and it has no rating yet. */
    public static function canRate(OrderItem $item, S $status): bool
    {
        return $status === S::Delivered && $item->product && ! $item->product->trashed()
            && ! ProductRating::query()->where('order_item_id', $item->id)->exists();
    }

    /** @throws StaleState */
    public function rate(Order $order, int $itemId, int $stars, ?string $comment): ProductRating
    {
        $rating = DB::transaction(function () use ($order, $itemId, $stars, $comment) {
            $item = OrderItem::query()->whereKey($itemId)
                ->whereHas('merchantOrder', fn ($q) => $q->where('order_id', $order->id))
                ->with(['merchantOrder', 'product'])->lockForUpdate()->first();
            if (! $item || ! self::canRate($item, $item->merchantOrder->status)) {
                throw new StaleState(__('ratings.cannot'));
            }

            return ProductRating::query()->create([
                'order_item_id' => $item->id,
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'stars' => $stars,
                'comment' => $comment === null || $comment === '' ? null : $comment,
                'name' => self::firstName($order->name),
                'status' => ProductRating::PENDING,
            ]);
        });
        $this->inbox->admins('notifications.admin.new_rating', ['name' => $rating->product->name], route('admin.ratings', absolute: false), AdminPermission::Review);

        return $rating;
    }

    /** The first word of the name on the order (D-463). */
    public static function firstName(?string $name): ?string
    {
        $first = Str::of((string) $name)->squish()->before(' ')->limit(100, '')->toString();

        return $first === '' ? null : $first;
    }

    /**
     * Approved ratings by product: [count, average in tenths], worked out without floats.
     *
     * @return array<int, array{0: int, 1: int}>
     */
    public static function summary(): array
    {
        return ProductRating::query()->where('status', ProductRating::APPROVED)
            ->selectRaw('product_id, count(*) as n, sum(stars) as total')->groupBy('product_id')->get()
            ->mapWithKeys(fn ($row) => [(int) $row->product_id => [(int) $row->n, intdiv((int) $row->total * 20 + (int) $row->n, 2 * (int) $row->n)]])
            ->all();
    }

    /** 43 tenths => "4.3". */
    public static function format(int $tenths): string
    {
        return intdiv($tenths, 10).'.'.($tenths % 10);
    }
}
