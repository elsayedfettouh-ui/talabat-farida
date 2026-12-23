<?php

namespace App\Livewire\Merchant;

use App\Account\MerchantGoogle;
use App\Auth\CodeNotSent;
use App\Auth\CodeResult;
use App\Auth\EmailCodes;
use App\Auth\Throttle;
use App\Content\Content;
use App\Enums\AdminPermission;
use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Http\Controllers\GoogleController;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Notifications\Inbox;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * New merchant sign-up in three steps (docs/12-accounts.md, part 4): data, email check
 * with a code sent by email (docs/14-egypt.md, part 3, D-224), then PDF files (D-044, D-066).
 * The same form lets a rejected merchant fix and resend (D-086); phone, email and
 * password are not changed there. With a Google account the email is already confirmed, so
 * the code and the password are skipped (docs/15-pre-launch.md, part 43, D-501).
 */
class Register extends Component
{
    use WithFileUploads;

    public const MAX_KB = 2048;

    public const IBAN_PATTERN = '/^EG\d{27}$/';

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

    /** The consent box of the last step (docs/15-pre-launch.md, part 10.3); asked again on a resend. */
    public bool $terms = false;

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $files = ['cr' => null, 'id' => null, 'iban' => null, 'vat' => null, 'extra' => null];

    /** "data", "email" or "files". */
    #[Locked]
    public string $step = 'data';

    /** The email that passed the code check. */
    #[Locked]
    public string $verified = '';

    /** The Google account signing up; empty for a sign-up by email. */
    #[Locked]
    public string $googleId = '';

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
        } elseif ($google = app(MerchantGoogle::class)->signUp()) {
            $this->googleId = $google['id'];
            $this->email = $this->verified = $google['email'];
            $this->contact_name = $google['name'];
        }
    }

    /** Signs up by email instead of the Google account. */
    public function withoutGoogle(MerchantGoogle $google): void
    {
        $google->forget();
        $this->reset('googleId', 'email', 'verified');
        $this->go('data');
    }

    public function next(EmailCodes $codes): void
    {
        $this->normalize();
        $this->validate($this->dataRules());

        if ($this->resubmit || $this->verified === $this->email) {
            $this->go('files');

            return;
        }
        if ($this->sendCode($codes)) {
            $this->go('email');
        }
    }

    public function resend(EmailCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        if ($this->step === 'email' && $this->sendCode($codes)) {
            $this->dispatch('toast', message: __('merchant.code.resent'));
        }
    }

    public function verify(EmailCodes $codes): void
    {
        // A new try shows only its own message (docs/10-testing.md, BUG-001).
        $this->resetErrorBag();
        $this->code = Digits::western(trim($this->code));
        if (! preg_match('/^\d{4}$/', $this->code)) {
            $this->addError('code', __('merchant.code.errors.code'));

            return;
        }
        $key = Throttle::key('merchant-verify', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError('code', __('panel.throttled', ['s' => $wait]));

            return;
        }

        $result = $codes->verify($this->email, EmailCodes::MERCHANT_REGISTER, $this->code);
        if ($result !== CodeResult::Ok) {
            Throttle::hit($key);
            $this->addError('code', __($result === CodeResult::Renew ? 'merchant.code.errors.renew' : 'merchant.code.errors.wrong'));

            return;
        }
        Throttle::clear($key);

        $this->verified = $this->email;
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
        if (! $this->resubmit && $this->verified !== $this->email) {
            $this->go('data');

            return;
        }
        $this->validate($this->fileRules() + ['terms' => 'accepted'], ['terms.accepted' => __('terms.required')]);

        return $this->resubmit ? $this->saveResubmit() : $this->saveNew();
    }

    public function render(): View
    {
        return view('livewire.merchant.register', [
            'current' => $this->resubmit ? $this->merchant()->documents->keyBy(fn ($d) => $d->type->value) : collect(),
            'governorates' => Governorate::query()->orderBy('sort_order')->orderBy('id')->pluck('name'),
            'google' => GoogleController::configured(),
            'steps' => $this->googleId !== '' ? Arr::except(__('panel.merchant.steps'), 'email') : __('panel.merchant.steps'),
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
                // Nobody knows this one: the merchant sets a password later if wanted (D-501).
                'password' => $this->googleId !== '' ? Str::random(40) : $this->password,
            ]);
            $user->merchant()->associate($merchant);
            $user->forceFill(['is_primary' => true, 'google_id' => $this->googleId ?: null])->save();
            $merchant->forceFill(['terms_accepted_at' => now(), 'terms_version' => Content::version('merchant_terms')])->save();

            $this->storeFiles($merchant);

            return $user;
        });

        app(Inbox::class)->admins('notifications.admin.new_merchant', ['name' => $user->merchant->trade_name], route('admin.merchants.show', $user->merchant_id, absolute: false), AdminPermission::Review);
        app(MerchantGoogle::class)->forget();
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
            $merchant->forceFill(['status' => MerchantStatus::Pending, 'rejection_reason' => null, 'terms_accepted_at' => now(), 'terms_version' => Content::version('merchant_terms')])->save();
            $this->storeFiles($merchant);
        });

        app(Inbox::class)->admins('notifications.admin.merchant_resubmitted', ['name' => $merchant->trade_name], route('admin.merchants.show', $merchant->id, absolute: false), AdminPermission::Review);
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

    private function sendCode(EmailCodes $codes): bool
    {
        $key = Throttle::key('merchant-send', $this->email);
        if ($wait = Throttle::wait($key)) {
            $this->addError($this->step === 'email' ? 'code' : 'email', __('panel.throttled', ['s' => $wait]));

            return false;
        }
        Throttle::hit($key);

        try {
            $wait = $codes->send($this->email, EmailCodes::MERCHANT_REGISTER);
        } catch (CodeNotSent $e) {
            $this->addError($this->step === 'email' ? 'code' : 'email', $e->getMessage());

            return false;
        }
        if ($wait > 0 && $this->step === 'email') {
            $this->addError('code', __('merchant.code.resend_in', ['s' => $wait]));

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
        // The Google email stays as Google confirmed it, whatever the browser sends.
        $this->email = $this->googleId !== '' ? $this->verified : mb_strtolower($this->email);
    }

    /** @return array<string, mixed> */
    private function dataRules(): array
    {
        $rules = [
            'trade_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:100'],
            'cr_number' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
            // Egyptian IBAN: EG and 27 digits, e.g. EG380019000500000000263180002 (docs/14-egypt.md, part 7).
            'iban' => ['required', 'string', 'regex:'.self::IBAN_PATTERN],
            // The tax registration number: 9 digits.
            'vat_number' => ['required_if:tax_enabled,true', 'nullable', 'string', 'regex:/^\d{9}$/'],
            'city' => ['required', Rule::in(Governorate::query()->pluck('name')->all())],
        ];
        if (! $this->resubmit) {
            $rules += [
                'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN, Rule::unique('merchant_users', 'phone')],
                'email' => ['required', 'email', 'max:191', Rule::unique('merchant_users', 'email')],
            ];
            if ($this->googleId === '') {
                $rules['password'] = ['required', 'confirmed', Password::min(8)->letters()->numbers()];
            }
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
