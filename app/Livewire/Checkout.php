<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Cart\CartReview;
use App\Catalog\Catalog;
use App\Orders\Order;
use App\Orders\OrderStore;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Checkout in three steps: details, payment, review (docs/05-storefront.md, part 6).
 * Payment is a placeholder: no card or bank data is ever asked for.
 */
class Checkout extends Component
{
    public const FIELDS = ['name', 'phone', 'city', 'area', 'address', 'note'];

    #[Locked]
    public int $step = 1;

    /** Highest step reached, so "edit" can only go back. */
    #[Locked]
    public int $reached = 1;

    public string $name = '';

    public string $phone = '';

    public string $city = '';

    public string $area = '';

    public string $address = '';

    public string $note = '';

    public string $pay = 'cod';

    /** Price or stock messages found when confirming. */
    #[Locked]
    public array $notices = [];

    public function next(): void
    {
        if ($this->step === 1) {
            $this->validateDetails();
        } elseif ($this->step === 2) {
            $this->validate(['pay' => ['required', Rule::in(Order::PAYMENTS)]]);
        } else {
            return;
        }

        $this->goTo($this->step + 1, force: true);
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
        $this->dispatch('step-changed');
    }

    public function confirm(Catalog $catalog, Cart $cart, OrderStore $orders)
    {
        if ($this->step !== 3) {
            return;
        }
        $this->notices = [];
        $customer = $this->validateDetails();
        if (! in_array($this->pay, Order::PAYMENTS, true)) {
            return $this->goTo(2);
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

        $orders->place($review, $customer, $this->pay);
        $cart->clear();

        return $this->redirect(url('/checkout/done'));
    }

    public function render(Catalog $catalog, Cart $cart): View
    {
        return view('livewire.checkout', ['review' => $cart->review($catalog)]);
    }

    private function mustGoBack(CartReview $review): bool
    {
        return $review->isEmpty() || $review->blocked;
    }

    /**
     * Arabic digits become Western digits, then every field is checked on the server.
     *
     * @return array{name: string, phone: string, city: string, area: string, address: string, note: string}
     */
    private function validateDetails(): array
    {
        foreach (self::FIELDS as $field) {
            $this->{$field} = trim(self::westernDigits($this->{$field}));
        }
        $this->phone = preg_replace('/[\s()\-]/u', '', $this->phone);

        $this->dispatch('form-checked');

        return $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'regex:/^\+?\d{8,15}$/'],
            'city' => ['required', 'string', 'min:2', 'max:120'],
            'area' => ['required', 'string', 'min:2', 'max:120'],
            'address' => ['required', 'string', 'min:5', 'max:120'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'name.*' => __('store.checkout.errors.name'),
            'phone.*' => __('store.checkout.errors.phone'),
            'city.*' => __('store.checkout.errors.city'),
            'area.*' => __('store.checkout.errors.area'),
            'address.*' => __('store.checkout.errors.address'),
            'note.*' => __('store.checkout.errors.note'),
        ]) + ['note' => ''];
    }

    private static function westernDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
