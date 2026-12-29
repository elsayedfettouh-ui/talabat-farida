<?php

namespace App\Livewire\Concerns;

use App\Account\Customer;
use App\Models\Governorate;
use App\Orders\ChosenGovernorate;
use App\Support\Digits;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Who asks, shared by the "order from the Gulf" form and "order it for me" on a product (docs/15-pre-launch.md, part 58):
 * a name, an Egyptian mobile and an open governorate, and one limit for both.
 */
trait AsksFromTheGulf
{
    public string $name = '';

    public string $phone = '';

    /** The governorate's name. */
    public string $city = '';

    protected function mountAsker(Customer $customer): void
    {
        $this->name = (string) $customer->user()?->name;
        $this->city = ChosenGovernorate::get()?->name ?? '';
    }

    protected function cleanAsker(): void
    {
        $this->name = Str::squish($this->name);
        $this->phone = Digits::phone($this->phone);
    }

    /** @return array<string, list<mixed>> */
    protected function askerRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'city' => ['required', 'string', Rule::in(Governorate::forCheckout()->pluck('name')->all())],
        ];
    }

    /** @return array<string, string> */
    protected function askerErrors(): array
    {
        return [
            'name.*' => __('store.checkout.errors.name'),
            'phone.*' => __('store.track.errors.phone'),
            'city.*' => __('store.checkout.errors.city'),
        ];
    }

    /** @return array{name: string, phone: string, city: string} */
    protected function asker(): array
    {
        return ['name' => $this->name, 'phone' => $this->phone, 'city' => $this->city];
    }

    /** True, with the message shown, when this address sent too many in an hour. */
    protected function tooMany(): bool
    {
        if (! RateLimiter::tooManyAttempts(self::limitKey(), self::MAX)) {
            return false;
        }
        $this->addError('send', __('special.errors.too_many'));

        return true;
    }

    protected function countIt(): void
    {
        RateLimiter::hit(self::limitKey(), 3600);
    }

    private static function limitKey(): string
    {
        return 'special:'.request()->ip();
    }
}
