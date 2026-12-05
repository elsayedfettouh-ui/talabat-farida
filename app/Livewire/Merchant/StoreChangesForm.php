<?php

namespace App\Livewire\Merchant;

use App\Enums\DocumentType;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Merchant\StoreChanges;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The request to change sensitive store data (docs/13-merchant.md, part 3.6 b, D-116).
 * Opens on the current data, or on the waiting request; saves only what changed.
 * The same checks as the sign-up form (docs/12-accounts.md, part 4).
 */
class StoreChangesForm extends Component
{
    use MerchantScreen;
    use WithFileUploads;

    public string $trade_name = '';

    public string $cr_number = '';

    public string $iban = '';

    public bool $tax_enabled = false;

    public string $vat_number = '';

    /** @var array<string, TemporaryUploadedFile|null> */
    public array $files = ['cr' => null, 'id' => null, 'iban' => null, 'vat' => null, 'extra' => null];

    public function mount(): void
    {
        $merchant = $this->user('store')->merchant;
        $values = array_merge(
            ['trade_name' => $merchant->trade_name, 'cr_number' => $merchant->cr_number, 'iban' => $merchant->iban, 'tax_enabled' => $merchant->tax_enabled, 'vat_number' => $merchant->vat_number],
            $merchant->pendingChange?->data ?? [],
        );
        $this->trade_name = (string) $values['trade_name'];
        $this->cr_number = (string) $values['cr_number'];
        $this->iban = (string) $values['iban'];
        $this->tax_enabled = (bool) $values['tax_enabled'];
        $this->vat_number = (string) $values['vat_number'];
    }

    public function submit()
    {
        $user = $this->user('store');
        $merchant = $user->merchant;
        $carried = $merchant->pendingChange?->documents ?? [];

        $this->trade_name = trim($this->trade_name);
        $this->cr_number = Digits::western(trim($this->cr_number));
        $this->vat_number = Digits::western(trim($this->vat_number));
        $this->iban = strtoupper(preg_replace('/\s+/', '', Digits::western($this->iban)));

        $hasVat = $merchant->documents()->where('type', DocumentType::Vat)->exists() || collect($carried)->contains('type', 'vat');
        $rules = [
            'trade_name' => ['required', 'string', 'max:150'],
            'cr_number' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
            'iban' => ['required', 'string', 'regex:/^[A-Z]{2}[0-9A-Z]{13,32}$/'],
            'vat_number' => ['required_if:tax_enabled,true', 'nullable', 'string', 'max:20', 'regex:/^\d+$/'],
        ];
        foreach (DocumentType::cases() as $type) {
            $required = $type === DocumentType::Vat && $this->tax_enabled && ! $hasVat;
            $rules['files.'.$type->value] = [$required ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:'.Register::MAX_KB];
        }
        $this->validate($rules, [], $this->attributeNames());

        $data = $this->changes($merchant);
        $files = array_filter($this->files);
        if (! $data && ! $files && ! $carried) {
            $this->addError('state', __('merchant.changes.unchanged'));

            return null;
        }

        StoreChanges::submit($user, $data, $files, $carried);

        session()->flash('toast', __('merchant.changes.sent'));

        return $this->redirect(route('merchant.store'));
    }

    /** Fields that differ from the merchant's current data. */
    private function changes(Merchant $merchant): array
    {
        $new = [
            'trade_name' => $this->trade_name,
            'cr_number' => $this->cr_number,
            'iban' => $this->iban,
            'tax_enabled' => $this->tax_enabled,
            'vat_number' => $this->vat_number === '' ? null : $this->vat_number,
        ];
        $changed = [];
        foreach (MerchantChangeRequest::FIELDS as $field) {
            $old = $merchant->{$field};
            if ($field === 'tax_enabled' ? (bool) $old !== $new[$field] : (string) $old !== (string) $new[$field]) {
                $changed[$field] = $new[$field];
            }
        }

        return $changed;
    }

    private function attributeNames(): array
    {
        $names = [
            'trade_name' => __('admin.merchants.trade_name'),
            'cr_number' => __('admin.merchants.cr_number'),
            'iban' => __('admin.merchants.iban'),
            'vat_number' => __('admin.merchants.vat_number'),
        ];
        foreach (DocumentType::cases() as $type) {
            $names['files.'.$type->value] = __('admin.documents.'.$type->value);
        }

        return $names;
    }

    public function render(): View
    {
        $merchant = $this->user('store')->merchant;

        return view('livewire.merchant.store-changes', [
            'current' => $merchant->documents->keyBy(fn ($d) => $d->type->value),
            'waiting' => collect($merchant->pendingChange?->documents ?? [])->keyBy('type'),
        ]);
    }
}
