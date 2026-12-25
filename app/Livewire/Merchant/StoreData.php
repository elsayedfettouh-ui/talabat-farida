<?php

namespace App\Livewire\Merchant;

use App\Admin\StaleState;
use App\Enums\ReviewStatus;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Merchant\StoreChanges;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Store data (docs/13-merchant.md, part 3.6, D-116): contact data changes at once; the
 * sensitive data is shown here and changed by a request. Shipping is priced per governorate
 * by the super admin (docs/14-egypt.md, part 5), and the city is a governorate.
 */
class StoreData extends Component
{
    use MerchantScreen;

    public string $contact_name = '';

    public string $city = '';

    public string $phone = '';

    public string $email = '';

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
    }

    public function save(): void
    {
        $merchant = $this->user('store')->merchant;

        $this->contact_name = trim($this->contact_name);
        $this->city = trim($this->city);
        $this->phone = Digits::phone($this->phone);
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'contact_name' => ['required', 'string', 'max:100'],
            'city' => ['required', Rule::in(Governorate::query()->pluck('name')->all())],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'email' => ['required', 'email', 'max:191'],
        ], [], [
            'contact_name' => __('admin.merchants.contact_name'),
            'city' => __('admin.merchants.city'),
            'phone' => __('merchant.store.phone'),
            'email' => __('merchant.store.email'),
        ]);

        $merchant->fill([
            'contact_name' => $this->contact_name,
            'city' => $this->city,
            'phone' => $this->phone,
            'email' => $this->email,
        ])->save();

        $this->fillFrom($merchant);
        $this->dispatch('form-saved');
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
            'governorates' => Governorate::query()->orderBy('sort_order')->orderBy('id')->pluck('name'),
            'documents' => $merchant->documents()->orderBy('id')->get(),
            'pending' => $last?->status === ReviewStatus::Pending ? $last : null,
            'rejected' => $last?->status === ReviewStatus::Rejected ? $last : null,
        ]);
    }
}
