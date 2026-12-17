<?php

namespace App\Support;

use App\Catalog\Product;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Traffic measurement with Meta Pixel and Google Analytics 4 (docs/15-pre-launch.md, part 22; D-401 to D-404).
 * Nothing loads until the buyer says yes on the consent bar; resources/js/tracking.js loads the tools and sends
 * the events. The page only carries the ids and the events, never the buyer's name, phone, email or address,
 * and never a merchant's name.
 */
final class Tracking
{
    /** The buyer's choice: "yes" or "no", for 180 days; JavaScript reads and writes it, so it is not encrypted. */
    public const COOKIE = 'tf_consent';

    public const META_PATTERN = '/^\d{10,20}$/';

    public const GA_PATTERN = '/^G-[A-Z0-9]{4,20}$/';

    /** Orders whose purchase was sent from this browser, so a reload does not send it again. */
    private const SENT = 'tracking.purchases';

    private const EVENTS = 'tracking.events';

    public static function metaId(): ?string
    {
        return Setting::read('meta_pixel_id') ?: null;
    }

    public static function gaId(): ?string
    {
        return Setting::read('ga4_id') ?: null;
    }

    /** False with no id: no bar and no code at all. */
    public static function enabled(): bool
    {
        return self::metaId() !== null || self::gaId() !== null;
    }

    /** "yes", "no", or null before the buyer chose. */
    public static function choice(Request $request): ?string
    {
        $value = $request->cookie(self::COOKIE);

        return in_array($value, ['yes', 'no'], true) ? $value : null;
    }

    public static function viewItem(Product $product): void
    {
        self::add(['name' => 'view_item', 'value' => $product->price, 'items' => [self::item($product->sku, $product->name, $product->price, 1)]]);
    }

    /** @param  list<array{sku: string, name: string, price: string, qty: int}>  $lines */
    public static function beginCheckout(string $value, array $lines): void
    {
        if ($lines !== []) {
            self::add(['name' => 'begin_checkout', 'value' => $value, 'items' => array_map(fn ($l) => self::item($l['sku'], $l['name'], $l['price'], $l['qty']), $lines)]);
        }
    }

    /** Once per order and browser; the order number is the event id for Meta and the transaction id for Google. */
    public static function purchase(Order $order): void
    {
        $sent = session(self::SENT, []);
        if (in_array($order->id, $sent, true)) {
            return;
        }
        session()->put(self::SENT, [...$sent, $order->id]);
        $items = [];
        foreach ($order->merchantOrders as $part) {
            foreach ($part->items as $item) {
                $items[] = self::item($item->sku, $item->product_name, Money::fromStored($item->unitShown()), $item->qty);
            }
        }
        self::add([
            'name' => 'purchase', 'id' => (string) $order->number, 'value' => Money::fromStored((string) $order->total),
            'shipping' => Money::fromStored($order->shippingShown()), 'items' => $items,
        ]);
    }

    /** What tracking.js needs, or null when no tool is on. */
    public static function config(Request $request): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        return [
            'meta' => self::metaId(),
            'ga' => self::gaId(),
            'currency' => Currency::code(),
            'choice' => self::choice($request),
            'events' => $request->attributes->get(self::EVENTS, []),
        ];
    }

    /** The page's events wait on its request until the layout writes them. */
    private static function add(array $event): void
    {
        $request = request();
        $request->attributes->set(self::EVENTS, [...$request->attributes->get(self::EVENTS, []), $event]);
    }

    private static function item(string $sku, string $name, string $price, int $qty): array
    {
        return ['id' => $sku, 'name' => $name, 'price' => $price, 'qty' => $qty];
    }
}
