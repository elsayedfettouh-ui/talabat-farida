<?php

namespace App\Orders;

use App\Account\Customer;
use App\Admin\Audit;
use App\Admin\StaleState;
use App\Catalog\Product;
use App\Catalog\Variant;
use App\Enums\AdminPermission;
use App\Enums\SpecialRequestStatus as S;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Notifications\Inbox;
use App\Stock\StockAlerts;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Language;
use App\Support\Money;
use App\Support\ProductImages;
use App\Support\WhatsApp;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * "Order from the Gulf" (docs/15-pre-launch.md, part 58, D-545 to D-550): a buyer asks for anything, the store
 * answers on WhatsApp with a price, takes a deposit and brings it. Nothing here touches the cart, the stock or the orders.
 */
final class SpecialRequests
{
    /** The deposit's percent of the price, and how long it takes to bring it, from /admin/settings (D-547, D-549). */
    public const PERCENT = 'special_deposit_percent';

    public const DEFAULT_PERCENT = 50;

    public const DAYS = 'special_days';

    public const DEFAULT_DAYS = '20 إلى 30 يوماً';

    /** Requests this browser sent, or opened by number and phone. */
    private const SEEN = 'special.seen';

    public const PHOTOS = 'special-requests';

    public function __construct(
        private readonly Session $session,
        private readonly Customer $customer,
        private readonly Inbox $inbox,
        private readonly Notify $notify,
    ) {}

    public static function percent(): int
    {
        return (int) Setting::read(self::PERCENT, (string) self::DEFAULT_PERCENT);
    }

    /** As typed in the settings, in Arabic. */
    public static function days(): string
    {
        return (string) Setting::read(self::DAYS, self::DEFAULT_DAYS);
    }

    /**
     * @param  array<string, mixed>  $data  item, budget (stored form or null), name, phone and city; and for a product what sendProduct() adds.
     *
     * @throws ValidationException When the photo cannot be read.
     */
    public function send(array $data, ?UploadedFile $photo = null): SpecialRequest
    {
        $path = $photo ? self::keepPhoto($photo) : null;
        try {
            $request = DB::transaction(fn () => SpecialRequest::query()->create($data + [
                'number' => PlaceOrder::nextNumber(),
                'customer_id' => $this->customer->user()?->id,
                'photo' => $path,
            ]));
        } catch (Throwable $e) {
            self::dropPhoto($path);
            throw $e;
        }

        $this->remember($request);
        $this->inbox->admins('special.admin.bell', ['number' => $request->number, 'item' => $request->title(60)],
            route('admin.requests.show', $request->number, absolute: false), AdminPermission::Orders);
        $this->notify->specialAsked($request);

        return $request;
    }

    /**
     * "Order it for me" on a store product that ran out (part 58.7, D-551): the price the page showed, tax included, and
     * the deposit on it are in the request from the start; the store may still change them until the deposit is paid.
     *
     * @param  Product  $product  Set on the variant the buyer picked.
     * @param  array{name: string, phone: string, city: string}  $asker
     */
    public function sendProduct(Product $product, int $qty, array $asker): SpecialRequest
    {
        $variant = ProductVariant::query()->with(['product', 'optionValue1', 'optionValue2'])->where('sku', $product->sku)->firstOrFail();

        return $this->send($asker + [
            // In Arabic, like every order, even from an English page.
            'item' => StockAlerts::name($variant).($qty > 1 ? ' × '.$qty : ''),
            'budget' => null,
            'product_variant_id' => $variant->id,
            'qty' => $qty,
            'days' => $variant->product->on_request_days ?: self::days(),
        ] + self::offer($product->priceMinor() * $qty));
    }

    /** By number, if this buyer may open it: their own when signed in, or one this browser sent or unlocked. */
    public function open(int $number): ?SpecialRequest
    {
        $request = SpecialRequest::query()->where('number', $number)->first();
        $user = $this->customer->user();
        $may = $request && (($user && $request->customer_id === $user->id) || in_array($request->id, $this->session->get(self::SEEN, []), true));

        return $may ? $request : null;
    }

    /** Number and phone together, like an order (D-014). */
    public function find(int $number, string $phone): ?SpecialRequest
    {
        $request = SpecialRequest::query()->where('number', $number)->where('phone', $phone)->first();
        if ($request) {
            $this->remember($request);
        }

        return $request;
    }

    /**
     * The store's price without delivery, the deposit on it at today's percent, and whether its delivery is free.
     *
     * @param  string  $price  As typed, with the currency's decimals.
     *
     * @throws StaleState once the deposit is paid: the price the buyer agreed to stays.
     */
    public function quote(SpecialRequest $request, string $price): SpecialRequest
    {
        return DB::transaction(function () use ($request, $price) {
            $locked = $this->lock($request);
            if (! $locked->status->priceOpen()) {
                throw new StaleState;
            }
            $before = $locked->price;
            $locked->forceFill(self::offer(Money::toMinor($price)))->save();
            Audit::record('request.price', $locked, [__('special.admin.price') => [$before === null ? null : Money::fromStored($before), Money::fromStored($locked->price)]]);

            return $locked;
        });
    }

    /**
     * One step forward or back, or cancelled with a reason the buyer sees. The steps with money or an order in them are
     * App\Orders\SpecialOrders': the deposit, a cancel after it, and the delivery, which follows the order.
     *
     * @param  S  $seen  The state the page showed; anything else means someone moved it first.
     *
     * @throws StaleState
     */
    public function move(SpecialRequest $request, S $seen, S $to, ?string $reason = null): SpecialRequest
    {
        return DB::transaction(function () use ($request, $seen, $to, $reason) {
            $locked = $this->lock($request);
            $from = $locked->status;
            $allowed = $to === S::Cancelled ? $from->cancellable() && $reason !== null : in_array($to, [$from->next(), $from->previous()], true);
            if ($from !== $seen || ! $allowed) {
                throw new StaleState;
            }
            $refused = match (true) {
                $from === S::Contacted && $to === S::Deposit => $locked->price === null ? 'price_first' : 'deposit_first',
                $to === S::Delivered => 'order_first',
                $to === S::Cancelled && $locked->held() => 'cancel_there',
                $locked->order_id !== null => 'follows_order',
                $from === S::Cancelled && $locked->deposit_paid !== null => 'no_reopen',
                default => null,
            };
            if ($refused) {
                throw new StaleState(__('special.admin.'.$refused));
            }

            // Going back forgets the dates after it.
            $dates = $to === S::Cancelled ? (array) $locked->dates
                : array_filter((array) $locked->dates, fn (string $key) => (S::tryFrom($key)?->step() ?? PHP_INT_MAX) < $to->step(), ARRAY_FILTER_USE_KEY);
            if ($to !== S::New) {
                $dates[$to->value] = now()->toIso8601ZuluString();
            }
            $locked->forceFill(['status' => $to, 'dates' => $dates ?: null, 'cancel_reason' => $to === S::Cancelled ? $reason : null]);
            // Back before the deposit: it was written by mistake.
            if ($from === S::Deposit && $to === S::Contacted) {
                $locked->forceFill(['deposit_paid' => null, 'deposit_method' => null, 'deposit_paid_on' => null]);
            }
            $locked->save();
            Audit::record($to === S::Cancelled ? 'request.cancel' : 'request.move', $locked, [__('admin.status') => [$from->label(), $to->label()]], $reason);

            return $locked;
        });
    }

    /** The store's WhatsApp message to the buyer for the state the request is in, always in Arabic. */
    public static function message(SpecialRequest $request): string
    {
        return Language::in(Language::ARABIC, function () use ($request) {
            $amount = fn (?string $stored) => $stored === null ? '' : Money::fromStored($stored).' '.Currency::symbol();
            $delivery = __('special.whatsapp.'.($request->free_delivery ? 'delivery_free' : 'delivery_added'), ['city' => $request->city]);
            $order = $request->status === S::Arrived ? $request->order : null;
            $key = match (true) {
                $request->status->priceOpen() => $request->price === null ? 'hello' : 'quote',
                $order !== null => 'order',
                $request->refund_due !== null => Amount::milli($request->refund_fee) > 0 ? 'refund_part' : 'refund_all',
                default => $request->status->value,
            };

            // The store writes this one itself, in /admin/content (part 58.12, D-561).
            if ($key === 'quote') {
                return QuoteMessage::for($request);
            }

            return __('special.whatsapp.'.$key, [
                'name' => $request->name,
                'number' => $request->number,
                'item' => $request->title(100),
                'price' => $amount($request->price),
                'deposit' => $amount($request->paid() ?? $request->deposit),
                'rest' => $amount($request->rest()),
                'delivery' => $delivery,
                'days' => $request->days ?: self::days(),
                'reason' => $request->cancel_reason,
                'address' => $order?->address(),
                'due' => $amount($order?->liveTotal()),
                'fee' => $amount($request->refund_fee),
                'fee_percent' => $request->refund_percent,
                'refund' => $amount($request->refund_due),
            ]);
        });
    }

    /** The buyer's link to the store's WhatsApp with the request in it, or null when the store has no number. */
    public static function buyerLink(SpecialRequest $request): ?string
    {
        return WhatsApp::link(Setting::read('contact_whatsapp'), __('special.buyer_message', ['number' => $request->number, 'item' => $request->title(200)]));
    }

    /**
     * What the product page says about the time and the delivery, for the cheapest variant that ran out: free, free from
     * the store's amount (more pieces may reach it), or added (part 58.8, D-552).
     */
    public static function deliveryText(Product $product): string
    {
        $prices = array_map(fn (Variant $v) => Money::toMinor($v->price), array_filter($product->variants, fn (Variant $v) => $v->qty < 1));
        $from = FreeShipping::stored();
        $key = match (true) {
            $from === null => 'delivery_text',
            FreeShipping::applies($prices ? min($prices) : $product->priceMinor()) => 'delivery_free',
            default => 'delivery_from',
        };

        return __('special.product.'.$key, [
            'days' => $product->requestDays,
            'amount' => $from === null ? '' : Money::fromStored($from).' '.Currency::symbol(),
        ]);
    }

    /**
     * A price with the deposit on it at today's percent, in stored form, and free delivery when it reaches the store's
     * free shipping amount, like an order (D-552). The cancel terms of today stay with it (D-557).
     *
     * @return array{price: string, deposit: string, deposit_percent: int, free_delivery: bool, refund_terms: array<string, int>}
     */
    public static function offer(int $minor): array
    {
        $percent = self::percent();

        return [
            'price' => Money::toStored(Money::format($minor)),
            'deposit' => Money::toStored(Money::format(Pricing::tax($minor, (string) $percent))),
            'deposit_percent' => $percent,
            'free_delivery' => FreeShipping::applies($minor),
            'refund_terms' => SpecialRefund::current(),
        ];
    }

    public static function dropPhoto(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * A clean JPG copy, at most 1200 pixels, on the private disk: what else was in the file (its place, hidden code) does not stay.
     *
     * @throws ValidationException
     */
    private static function keepPhoto(UploadedFile $file): string
    {
        $memory = ini_get('memory_limit');
        ini_set('memory_limit', '512M');
        try {
            $jpeg = ProductImages::jpeg(ProductImages::fit(ProductImages::read((string) $file->getRealPath()), ProductImages::LARGE));
        } finally {
            ini_set('memory_limit', $memory);
        }
        Storage::disk('local')->put($path = self::PHOTOS.'/'.Str::random(40).'.jpg', $jpeg);

        return $path;
    }

    private function lock(SpecialRequest $request): SpecialRequest
    {
        return SpecialRequest::query()->whereKey($request->id)->lockForUpdate()->first() ?? throw new StaleState;
    }

    private function remember(SpecialRequest $request): void
    {
        $seen = $this->session->get(self::SEEN, []);
        $seen[] = $request->id;
        $this->session->put(self::SEEN, array_values(array_unique($seen)));
    }
}
