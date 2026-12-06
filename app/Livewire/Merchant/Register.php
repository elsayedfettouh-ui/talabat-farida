<?php

namespace App\Livewire\Merchant;

use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\PhoneCodes;
use App\Auth\Throttle;
use App\Enums\CodeGuard;
use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * New merchant sign-up in three steps (docs/12-accounts.md, part 4): data,
 * phone check with a code (D-087), then PDF files (D-044, D-066). The same
 * form lets a rejected merchant fix and resend (D-086); phone, email and
 * password are not changed there.
 */
class Register extends Component
{
    use WithFileUploads;

    public const MAX_KB = 2048;

    public string $trade_name = '';

    public string $contact_name = '';

    public string $phone = '';

    public string $email = '';

    public string $cr_number = '';

    public string $iban = '';

    public string $vat_number = '';

    public string $city = '';

    public bool $tax_enabled = false;

    public string $password = '';

    public string $password_confirmation = '';

    public string $code = '';

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $files = ['cr' => null, 'id' => null, 'iban' => null, 'vat' => null, 'extra' => null];

    /** "data", "phone" or "files". */
    #[Locked]
    public string $step = 'data';

    /** The phone that passed the code check. */
    #[Locked]
    public string $verified = '';

    #[Locked]
    public bool $resubmit = false;

    public function mount(bool $resubmit = false): void
    {
        $this->resubmit = $resubmit;
        if ($resubmit) {
            $merchant = $this->merchant();
            foreach (['trade_name', 'contact_name', 'phone', 'email', 'cr_number', 'iban', 'vat_number', 'city'] as $field) {
                $this->{$field} = (string) $merchant->{$field};
            }
            $this->tax_enabled = $merchant->tax_enabled;
        }
    }

    public function next(PhoneCodes $codes): void
    {
        $this->normalize();
        $this->validate($this->dataRules());

        if ($this->resubmit || $this->verified === $this->phone) {
            $this->go('files');

            return;
        }
        if (! $codes->available()) {
            $this->addError('phone', __('store.login.errors.unavailable'));

            return;
        }
        if ($this->sendCode($codes)) {
            $this->go('phone');
        }
    }

    public function resend(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        if ($this->step === 'phone' && $this->sendCode($codes)) {
            $this->dispatch('toast', message: __('store.login.resent'));
        }
    }

    public function verify(PhoneCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->code = Digits::western(trim($this->code));
        if (! preg_match('/^\d{4}$/', $this->code)) {
            $this->addError('code', __('store.login.errors.code'));

            return;
        }
        $key = Throttle::key('merchant-verify', $this->phone);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $result = $codes->verify($this->phone, CodeGuard::Merchant, $this->code);
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'store.login.errors.renew' : 'store.login.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        $this->verified = $this->phone;
        $this->code = '';
        $this->go('files');
    }

    public function back(): void
    {
        $this->go('data');
    }

    public function submit()
    {
        $this->normalize();
        $this->validate($this->dataRules());
        if (! $this->resubmit && $this->verified !== $this->phone) {
            $this->go('data');

            return;
        }
        $this->validate($this->fileRules());

        return $this->resubmit ? $this->saveResubmit() : $this->saveNew();
    }

    public function render(): View
    {
        return view('livewire.merchant.register', [
            'current' => $this->resubmit ? $this->merchant()->documents->keyBy(fn ($d) => $d->type->value) : collect(),
        ]);
    }

    private function saveNew()
    {
        $user = DB::transaction(function () {
            $merchant = Merchant::create($this->merchantData());

            $user = new MerchantUser([
                'name' => $this->contact_name,
                'email' => $this->email,
                'phone' => $this->phone,
                'password' => $this->password,
            ]);
            $user->merchant()->associate($merchant);
            $user->forceFill(['is_primary' => true])->save();

            $this->storeFiles($merchant);

            return $user;
        });

        Auth::guard('merchant')->login($user, true);
        session()->flash('toast', __('panel.merchant.sent'));

        return $this->redirect(route('merchant.status'));
    }

    private function saveResubmit()
    {
        $merchant = $this->merchant();
        if ($merchant->status !== MerchantStatus::Rejected) {
            return $this->redirect(route('merchant.status'));
        }

        DB::transaction(function () use ($merchant) {
            $merchant->fill($this->merchantData());
            $merchant->forceFill(['status' => MerchantStatus::Pending, 'rejection_reason' => null])->save();
            $this->storeFiles($merchant);
        });

        session()->flash('toast', __('panel.merchant.resent'));

        return $this->redirect(route('merchant.status'));
    }

    private function storeFiles(Merchant $merchant): void
    {
        foreach ($this->files as $type => $file) {
            if (! $file) {
                continue;
            }
            $old = $merchant->documents()->where('type', $type)->first();
            $path = $file->store('merchant-documents/'.$merchant->id, 'local');
            $merchant->documents()->updateOrCreate(['type' => $type], [
                'path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'size' => $file->getSize(),
            ]);
            if ($old) {
                Storage::disk('local')->delete($old->path);
            }
        }
    }

    /** @return array<string, mixed> */
    private function merchantData(): array
    {
        $data = [
            'trade_name' => $this->trade_name,
            'contact_name' => $this->contact_name,
            'cr_number' => $this->cr_number,
            'iban' => $this->iban,
            'vat_number' => $this->vat_number !== '' ? $this->vat_number : null,
            'city' => $this->city,
            'tax_enabled' => $this->tax_enabled,
        ];
        if (! $this->resubmit) {
            $data += ['phone' => $this->phone, 'email' => $this->email];
        }

        return $data;
    }

    private function sendCode(PhoneCodes $codes): bool
    {
        $key = Throttle::key('merchant-send', $this->phone);
        if ($wait = Throttle::wait($key)) {
            $this->addError($this->step === 'phone' ? 'code' : 'phone', __('panel.throttled', ['s' => $wait]));

            return false;
        }
        Throttle::hit($key);

        try {
            $wait = $codes->send($this->phone, CodeGuard::Merchant);
        } catch (CodeNotSent $e) {
            $this->addError($this->step === 'phone' ? 'code' : 'phone', $e->getMessage());

            return false;
        }
        if ($wait > 0 && $this->step === 'phone') {
            $this->addError('code', __('store.login.resend_in', ['s' => $wait]));

            return false;
        }

        return true;
    }

    private function go(string $step): void
    {
        $this->step = $step;
        $this->resetErrorBag();
        $this->dispatch('step-changed');
    }

    private function normalize(): void
    {
        foreach (['trade_name', 'contact_name', 'email', 'cr_number', 'vat_number', 'city'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $this->phone = Digits::phone($this->phone);
        $this->cr_number = Digits::western($this->cr_number);
        $this->vat_number = Digits::western($this->vat_number);
        $this->iban = strtoupper(preg_replace('/\s+/', '', Digits::western($this->iban)));
        $this->email = mb_strtolower($this->email);
    }

    /** @return array<string, mixed> */
    private function dataRules(): array
    {
        $rules = [
            'trade_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'cr_number' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
            'iban' => ['required', 'string', 'regex:/^[A-Z]{2}[0-9A-Z]{13,32}$/'],
            'vat_number' => ['required_if:tax_enabled,true', 'nullable', 'string', 'max:20', 'regex:/^\d+$/'],
            'city' => ['required', 'string', 'max:100'],
        ];
        if (! $this->resubmit) {
            $rules += [
                'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN, Rule::unique('merchant_users', 'phone')],
                'email' => ['required', 'email', 'max:191', Rule::unique('merchant_users', 'email')],
                'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ];
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    private function fileRules(): array
    {
        $current = $this->resubmit ? $this->merchant()->documents->pluck('type')->map->value->all() : [];
        $rules = [];
        foreach (DocumentType::cases() as $type) {
            $needed = match ($type) {
                DocumentType::Vat => $this->tax_enabled,
                DocumentType::Extra => false,
                default => true,
            };
            $required = $needed && ! in_array($type->value, $current, true);
            $rules['files.'.$type->value] = [$required ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:'.self::MAX_KB];
        }

        return $rules;
    }

    private function merchant(): Merchant
    {
        return Auth::guard('merchant')->user()->merchant;
    }
}
