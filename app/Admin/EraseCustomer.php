<?php

namespace App\Admin;

use App\Enums\MerchantOrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\SpecialRequestStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductRating;
use App\Models\SpecialRequest;
use App\Models\StockAlert;
use App\Models\WishlistItem;
use App\Notifications\Inbox;
use App\Orders\SpecialRequests;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Removes a buyer's personal data on their request (D-160, docs/09-security.md, part 7).
 * Orders stay with their amounts and lines, without name, phone, email and address; the account
 * loses its email and Google link (docs/14-egypt.md, part 2). Cannot be undone.
 */
final class EraseCustomer
{
    /** What replaces the phone in the buyer's orders; the name and address get admin.customers.erase.value. */
    public const ERASED_PHONE = 'deleted';

    /**
     * @return int How many orders were cleared.
     *
     * @throws RuntimeException With the open order numbers when one has not finished yet.
     */
    public static function run(Customer $customer): int
    {
        return DB::transaction(function () use ($customer) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $orders = Order::query()->ofCustomer($customer)->with('merchantOrders:id,order_id,status')->lockForUpdate()->get();
            $phones = $orders->pluck('phone')->push($customer->phone)->filter()->unique()->values()->all();

            $open = $orders->filter(fn (Order $o) => $o->payment_status === PaymentStatus::Pending
                || $o->merchantOrders->contains(fn ($m) => in_array($m->status, [MerchantOrderStatus::New, MerchantOrderStatus::Confirmed, MerchantOrderStatus::Ready, MerchantOrderStatus::Shipped], true)));
            // Their special requests: one with a deposit paid, or waiting for its refund, is as open as an order (docs/15-pre-launch.md, part 58).
            $requests = SpecialRequest::query()->where(fn ($q) => $q->where('customer_id', $customer->id)->orWhereIn('phone', $phones))->lockForUpdate()->get();
            $numbers = $open->pluck('number')->concat($requests->filter(fn (SpecialRequest $r) => $r->held() || $r->refundWaits())->pluck('number'))->unique();
            if ($numbers->isNotEmpty()) {
                throw new RuntimeException(__('admin.customers.erase.open', ['numbers' => $numbers->implode('، ')]));
            }

            $erased = __('admin.customers.erase.value');
            Order::query()->whereKey($orders->modelKeys())->update([
                'name' => $erased,
                'phone' => self::ERASED_PHONE,
                'email' => null,
                'area' => $erased,
                'address' => $erased,
                'note' => null,
            ]);

            // Their ratings lose the first name, and their wishlist goes (docs/15-pre-launch.md, parts 30 and 31).
            ProductRating::query()->whereIn('order_id', $orders->modelKeys())->update(['name' => null]);
            WishlistItem::query()->where('customer_id', $customer->id)->delete();
            // And what they wait for, by account or by a number of theirs (part 48).
            StockAlert::query()->where('customer_id', $customer->id)->orWhereIn('phone', $phones)->delete();
            // Delivered requests stay with their amounts only; the rest go.
            foreach ($requests as $request) {
                SpecialRequests::dropPhoto($request->photo);
                $request->status === SpecialRequestStatus::Delivered
                    ? $request->forceFill(['name' => $erased, 'phone' => self::ERASED_PHONE, 'photo' => null])->save()
                    : $request->delete();
            }
            $customer->addresses()->delete();
            Inbox::forget($customer);
            $customer->forceFill(['name' => null, 'phone' => null, 'email' => null, 'google_id' => null])->save();
            $customer->delete();

            Audit::record('customer.erased', $customer, [__('admin.customers.orders') => [null, $orders->count()]]);

            return $orders->count();
        });
    }
}
