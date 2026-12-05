<?php

namespace App\Livewire\Merchant;

use App\Admin\StaleState;
use App\Enums\ReviewStatus;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Merchant\StoreChanges;
use App\Models\Merchant;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Store data (docs/13-merchant.md, part 3.6, D-116): contact data and the shipping fee
 * change at once; the sensitive data is shown here and changed by a request.
 */
class StoreData extends Component
{
    use MerchantScreen;

    public string $contact_name = '';

    public string $city = '';

    public string $phone = '';

    public string $email = '';

    public string $shipping_fee = '';

    public function mount(): void
    {
        $this->fillFrom($this->user('store')->merchant);
    }

    private function fillFrom(Merchant $merchant): void
    {
        $this->contact_name = $merchant->contact_name;
        $this->city = (string) $merchant->city;
        $this->phone = $merchant->phone;
        $this->email = $merchant->email;
        $this->shipping_fee = Money::fromStored($merchant->shipping_fee);
    }

    public function save(): void
    {
        $merchant = $this->user('store')->merchant;

        $this->contact_name = trim($this->contact_name);
        $this->city = trim($this->city);
        $this->phone = Digits::phone($this->phone);
        $this->email = mb_strtolower(trim($this->email));
        $this->shipping_fee = Digits::western(trim($this->shipping_fee));

        $this->validate([
            'contact_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'email' => ['required', 'email', 'max:191'],
            'shipping_fee' => ['required', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/'],
        ], [], [
            'contact_name' => __('admin.merchants.contact_name'),
            'city' => __('admin.merchants.city'),
            'phone' => __('merchant.store.phone'),
            'email' => __('merchant.store.email'),
            'shipping_fee' => __('admin.merchants.shipping_fee'),
        ]);

        $merchant->fill([
            'contact_name' => $this->contact_name,
            'city' => $this->city,
            'phone' => $this->phone,
            'email' => $this->email,
            'shipping_fee' => Money::toStored($this->shipping_fee),
        ])->save();

        $this->fillFrom($merchant);
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function withdraw(): void
    {
        try {
            StoreChanges::withdraw($this->user('store'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());

            return;
        }
        $this->dispatch('toast', message: __('merchant.changes.withdrawn'));
    }

    public function render(): View
    {
        $merchant = $this->user('store')->merchant;
        $last = $merchant->changeRequests()->latest('id')->first();

        return view('livewire.merchant.store-data', [
            'merchant' => $merchant,
            'documents' => $merchant->documents()->orderBy('id')->get(),
            'pending' => $last?->status === ReviewStatus::Pending ? $last : null,
            'rejected' => $last?->status === ReviewStatus::Rejected ? $last : null,
        ]);
    }
}
