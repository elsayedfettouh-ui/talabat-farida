<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Cart\Cart;
use App\Cart\CartReview;
use App\Catalog\Catalog;
use App\Enums\PaymentMethod;
use App\Models\Coupon;
use App\Models\Governorate;
use App\Orders\CartChanged;
use App\Orders\ChosenGovernorate;
use App\Orders\CouponRefused;
use App\Orders\Coupons;
use App\Orders\FreeShipping;
use App\Orders\PlaceOrder;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Checkout in three steps: details, payment, review (docs/05-storefront.md, part 6).
 * Payment is cash on delivery (D-217). The governorate sets the shipping, once per shipment
 * (docs/14-egypt.md, part 5); a guest must give an email for the order messages (D-237).
 * Confirming writes the order (docs/06-orders.md, part 5).
 */
class Checkout extends Component
{
    public const FIELDS = ['name', 'phone', 'email', 'city', 'area', 'address', 'note'];

    public const MAX_ORDERS = 10;

    /** Seconds. */
    public const ORDERS_WINDOW = 3600;

    #[Locked]
    public int $step = 1;

    /** Highest step reached, so "edit" can only go back. */
    #[Locked]
    public int $reached = 1;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** The governorate's name. */
    public string $city = '';

    public string $area = '';

    public string $address = '';

    public string $note = '';

    public string $pay = 'cod';

    /** The buyer read the terms and agrees (docs/15-pre-launch.md, part 13.4, D-331). Never ticked by default. */
    public bool $terms = false;

    /** The code typed in the review step (docs/15-pre-launch.md, part 21.5). */
    public string $couponInput = '';

    /** The code applied, checked on the server; the discount is worked out again on every render. */
    #[Locked]
    public ?string $coupon = null;

    /** Price or stock messages found when confirming. */
    #[Locked]
    public array $notices = [];

    /** The free shipping amount the buyer last saw, so a change before "confirm" sends them back to the cart (part 23.4). */
    #[Locked]
    public ?string $freeFrom = null;

    /** The shipping the buyer last saw, for the same reason (docs/14-egypt.md, part 5.1, D-510). */
    #[Locked]
    public ?int $shippingShown = null;

    public function next(): void
    {
        if ($this->step === 1) {
            $this->validateDetails();
            if ($message = $this->undelivered()) {
                $this->addError('city', $message);

                return;
            }
        } elseif ($this->step === 2) {
            $this->validate(['pay' => ['required', Rule::in(self::payments())]]);
        } else {
            return;
        }

        $this->goTo($this->step + 1, force: true);
    }

    /** A governorate chosen here is kept too, for the product pages and the cart (part 24.3). */
    public function updatedCity(): void
    {
        ChosenGovernorate::put($this->city);
    }

    /** A code from a ?coupon= link waits in the session; the review step applies it, or says why it cannot. */
    public function mount(): void
    {
        $this->couponInput = (string) session(Coupons::SESSION, '');
        // Starts with the governorate chosen on a product page (docs/15-pre-launch.md, part 24.3).
        $this->city = ChosenGovernorate::get()?->name ?? '';
    }

    public function applyCoupon(Catalog $catalog, Cart $cart): void
    {
        $this->resetErrorBag('coupon');
        $code = Coupons::normalize($this->couponInput);
        if ($code === '') {
            return;
        }
        try {
            app(Coupons::class)->check($code, $cart->review($catalog)->totalMinor, $this->phone !== '' ? $this->phone : null);
            $this->coupon = $code;
            $this->couponInput = $code;
            session()->put(Coupons::SESSION, $code);
        } catch (CouponRefused $e) {
            $this->coupon = null;
            session()->forget(Coupons::SESSION);
            $this->addError('coupon', $e->getMessage());
        }
    }

    public function removeCoupon(): void
    {
        $this->coupon = null;
        $this->couponInput = '';
        session()->forget(Coupons::SESSION);
        $this->resetErrorBag('coupon');
    }

    /** @return list<string> Methods that work now (D-131). */
    private static function payments(): array
    {
        return array_map(fn (PaymentMethod $m) => $m->value, array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->enabled()));
    }

    public function back(): void
    {
        $this->goTo($this->step - 1);
    }

    public function goTo(int $step, bool $force = false): void
    {
        if ($step < 1 || $step > 3 || (! $force && $step > $this->reached)) {
            return;
        }
        $this->step = $step;
        $this->reached = max($this->reached, $step);
        // The phone is known now, so "once per phone" can be checked (part 21.5).
        if ($step === 3 && $this->coupon === null && $this->couponInput !== '') {
            $this->applyCoupon(app(Catalog::class), app(Cart::class));
        }
        $this->dispatch('step-changed');
    }

    public function confirm(Catalog $catalog, Cart $cart, PlaceOrder $orders, Customer $buyer)
    {
        if ($this->step !== 3) {
            return;
        }
        $this->notices = [];
        $customer = $this->validateDetails();
        if (! in_array($this->pay, self::payments(), true)) {
            return $this->goTo(2);
        }
        if (! $this->terms) {
            $this->addError('terms', __('store.checkout.terms_required'));

            return;
        }

        // Check the cart again: prices or stock may have changed (part 5).
        $review = $cart->review($catalog);
        if ($this->mustGoBack($review)) {
            return $this->redirect(url('/cart'));
        }
        if ($review->notices) {
            $this->notices = $review->notices;

            return;
        }

        // At most 10 orders an hour from one address (docs/09-security.md, M-1).
        $key = 'checkout:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ORDERS)) {
            $this->addError('confirm', __('store.checkout.too_many'));

            return;
        }

        $governorate = Governorate::openNamed($this->city);
        if (! $governorate) {
            return $this->goTo(1);
        }
        $priced = $this->withCoupon($review)->to($governorate);
        if ($message = $priced->undeliveredMessage()) {
            $this->goTo(1);
            $this->addError('city', $message);

            return;
        }
        if (FreeShipping::stored() !== $this->freeFrom || $priced->shippingMinor() !== $this->shippingShown) {
            session()->flash('toast', __('store.checkout.changed'));

            return $this->redirect(url('/cart'));
        }

        try {
            $order = $orders->place($priced, $customer, PaymentMethod::from($this->pay), $buyer->user()?->id, $governorate);
            RateLimiter::hit($key, self::ORDERS_WINDOW);
        } catch (CouponRefused $e) {
            // The order is not placed; the buyer stays on the review with the message (part 21.5).
            $this->coupon = null;
            session()->forget(Coupons::SESSION);
            $this->addError('coupon', $e->getMessage());

            return;
        } catch (CartChanged) {
            // Someone took the stock or a price changed in the meantime (docs/06-orders.md, part 5).
            session()->flash('toast', __('store.checkout.changed'));

            return $this->redirect(url('/cart'));
        }
        $cart->clear();
        session()->forget(Coupons::SESSION);

        return $this->redirect(url('/checkout/done'));
    }

    public function render(Catalog $catalog, Cart $cart, Customer $buyer): View
    {
        $this->freeFrom = FreeShipping::stored();

        $review = $this->withCoupon($cart->review($catalog))->to(Governorate::openNamed($this->city));
        $this->shippingShown = $review->shippingMinor();

        return view('livewire.checkout', [
            'review' => $review,
            'governorates' => Governorate::forCheckout(),
            'guest' => ! $buyer->check(),
        ]);
    }

    /** Products whose merchant does not deliver to the chosen governorate, as a message, or null (D-511). */
    private function undelivered(): ?string
    {
        return app(Cart::class)->review(app(Catalog::class))->to(Governorate::openNamed($this->city))->undeliveredMessage();
    }

    /** The review with the applied coupon's discount, worked out from the products as they are now. */
    private function withCoupon(CartReview $review): CartReview
    {
        if ($this->coupon === null) {
            return $review;
        }
        $coupon = Coupon::query()->where('code', $this->coupon)->first();

        return $coupon ? $review->withCoupon($coupon->code, Coupons::discount($coupon, $review->totalMinor)) : $review;
    }

    private function mustGoBack(CartReview $review): bool
    {
        return $review->isEmpty() || $review->blocked;
    }

    /**
     * Arabic digits become Western digits, then every field is checked on the server.
     *
     * A signed-in buyer's email is the Google one (docs/14-egypt.md, part 2).
     *
     * @return array{name: string, phone: string, email: string, city: string, area: string, address: string, note: string}
     */
    private function validateDetails(): array
    {
        foreach (self::FIELDS as $field) {
            $this->{$field} = trim(Digits::western($this->{$field}));
        }
        $this->phone = Digits::phone($this->phone);
        $signedIn = app(Customer::class)->user();
        if ($signedIn?->email) {
            $this->email = $signedIn->email;
        }

        $this->dispatch('form-checked');

        return $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'email' => ['required', 'email:rfc', 'max:191'],
            'city' => ['required', 'string', Rule::in(Governorate::forCheckout()->pluck('name')->all())],
            'area' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:5', 'max:120'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'name.*' => __('store.checkout.errors.name'),
            'phone.*' => __('store.checkout.errors.phone'),
            'email.*' => __('store.checkout.errors.email'),
            'city.*' => __('store.checkout.errors.city'),
            'area.*' => __('store.checkout.errors.area'),
            'address.*' => __('store.checkout.errors.address'),
            'note.*' => __('store.checkout.errors.note'),
        ]) + ['note' => ''];
    }
}
