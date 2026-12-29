<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Models\Governorate;
use App\Orders\ChosenGovernorate;
use App\Orders\SpecialRequests;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The "order from the Gulf" form (docs/15-pre-launch.md, part 58, D-545). Guests too, with an Egyptian mobile number. */
class SpecialRequestForm extends Component
{
    use WithFileUploads;

    /** Requests one address may send in an hour. */
    public const MAX = 10;

    public const PHOTO_MAX_KB = 5120;

    public const ITEM_MAX = 500;

    public string $item = '';

    public $photo = null;

    public string $budget = '';

    public string $name = '';

    public string $phone = '';

    /** The governorate's name. */
    public string $city = '';

    /** @param  string  $item  What the buyer searched for, when they came from a search with no results. */
    public function mount(Customer $customer, string $item = ''): void
    {
        $this->item = Str::limit(Str::squish($item), 100, '');
        $this->name = (string) $customer->user()?->name;
        $this->city = ChosenGovernorate::get()?->name ?? '';
    }

    /** The wrong file is told right away, not after the whole form is filled. */
    public function updatedPhoto(): void
    {
        $this->validatePhoto();
    }

    public function removePhoto(): void
    {
        $this->photo = null;
        $this->resetErrorBag('photo');
    }

    public function send(SpecialRequests $requests)
    {
        $this->item = trim($this->item);
        $this->name = Str::squish($this->name);
        $this->phone = Digits::phone($this->phone);
        $this->budget = str_replace([',', '،', ' '], '', Digits::western(trim($this->budget)));
        $this->dispatch('form-checked');
        $decimals = Currency::decimals();
        $this->validate([
            'item' => ['required', 'string', 'min:3', 'max:'.self::ITEM_MAX],
            'photo' => $this->photoRules(),
            'budget' => ['nullable', 'regex:/^\d{1,9}(\.\d{1,'.$decimals.'})?$/', 'numeric', 'gt:0'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'city' => ['required', 'string', Rule::in(Governorate::forCheckout()->pluck('name')->all())],
        ], $this->errors());

        $key = 'special:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX)) {
            $this->addError('send', __('special.errors.too_many'));

            return null;
        }
        try {
            $request = $requests->send([
                'item' => $this->item,
                'budget' => $this->budget === '' ? null : Money::toStored($this->budget),
                'name' => $this->name,
                'phone' => $this->phone,
                'city' => $this->city,
            ], $this->photo);
        } catch (ValidationException) {
            $this->addError('photo', __('special.errors.photo'));

            return null;
        }
        RateLimiter::hit($key, 3600);
        session()->flash('special.sent', true);

        return $this->redirect(route('request.show', $request->number));
    }

    public function render(): View
    {
        return view('livewire.special-request-form', ['governorates' => Governorate::forCheckout()]);
    }

    private function validatePhoto(): void
    {
        try {
            $this->validateOnly('photo', ['photo' => $this->photoRules()], $this->errors());
        } catch (ValidationException $e) {
            $this->photo = null;
            throw $e;
        }
    }

    /** @return list<string> */
    private function photoRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::PHOTO_MAX_KB];
    }

    /** @return array<string, string> */
    private function errors(): array
    {
        return [
            'item.*' => __('special.errors.item'),
            'photo.max' => __('special.errors.photo_size'),
            'photo.*' => __('special.errors.photo'),
            'budget.*' => __('special.errors.budget'),
            'name.*' => __('store.checkout.errors.name'),
            'phone.*' => __('store.track.errors.phone'),
            'city.*' => __('store.checkout.errors.city'),
        ];
    }
}
