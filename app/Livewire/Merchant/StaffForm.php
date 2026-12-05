<?php

namespace App\Livewire\Merchant;

use App\Enums\MerchantPermission;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\MerchantUser;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Add a staff account or change it (docs/13-merchant.md, part 3.7, D-089, D-119).
 * A new account and a reset password both start with a first password the staff
 * member must change; a reset also signs out the account's open sessions.
 */
class StaffForm extends Component
{
    use MerchantScreen;

    #[Locked]
    public ?int $staffId = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    /** @var list<string> */
    public array $permissions = [];

    public string $new_password = '';

    public function mount(?MerchantUser $staff = null): void
    {
        if ($staff?->exists) {
            $this->staffId = $staff->id;
            $this->name = $staff->name;
            $this->email = $staff->email;
            $this->phone = $staff->phone;
            $this->permissions = $staff->permissions ?? [];
        }
    }

    public function save()
    {
        $owner = $this->user('primary');
        $staff = $this->staff();

        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));
        $this->phone = Digits::phone($this->phone);

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => [Rule::enum(MerchantPermission::class)],
        ];
        if (! $staff) {
            // Emails and phones of deleted accounts stay taken (docs/13-merchant.md, suggestions).
            $rules += [
                'email' => ['required', 'email', 'max:191', Rule::unique('merchant_users', 'email')],
                'phone' => ['required', 'regex:'.Digits::PHONE_PATTERN, Rule::unique('merchant_users', 'phone')],
                'password' => ['required', Password::min(8)->letters()->numbers()],
            ];
        }
        $this->validate($rules, [], $this->attributeNames());

        $permissions = array_values(array_intersect(array_column(MerchantPermission::cases(), 'value'), $this->permissions));
        if ($staff) {
            $staff->fill(['name' => $this->name, 'permissions' => $permissions])->save();
            session()->flash('toast', __('admin.saved'));
        } else {
            $staff = new MerchantUser([
                'name' => $this->name,
                'email' => $this->email,
                'phone' => $this->phone,
                'password' => $this->password,
                'permissions' => $permissions,
            ]);
            $staff->merchant()->associate($owner->merchant_id);
            $staff->forceFill(['is_primary' => false, 'must_change_password' => true])->save();
            session()->flash('toast', __('merchant.staff.added_toast', ['name' => $staff->name]));
        }

        return $this->redirect(route('merchant.staff'));
    }

    /** A new first password; the staff member changes it on the next sign-in. */
    public function resetPassword(): void
    {
        $this->user('primary');
        $staff = $this->staff() ?? abort(404);
        $this->validate(['new_password' => ['required', Password::min(8)->letters()->numbers()]], [], ['new_password' => __('merchant.staff.new_password')]);

        // A new password hash signs out the account's other sessions (auth.session).
        $staff->forceFill(['password' => $this->new_password, 'must_change_password' => true, 'remember_token' => null])->save();

        $this->new_password = '';
        $this->dispatch('toast', message: __('merchant.staff.reset_done', ['name' => $staff->name]));
    }

    private function staff(): ?MerchantUser
    {
        if (! $this->staffId) {
            return null;
        }
        $owner = $this->user('primary');

        return MerchantUser::query()->where('merchant_id', $owner->merchant_id)->where('is_primary', false)->find($this->staffId) ?? abort(404);
    }

    private function attributeNames(): array
    {
        return [
            'name' => __('merchant.staff.name'),
            'email' => __('merchant.staff.email'),
            'phone' => __('merchant.staff.phone'),
            'password' => __('merchant.staff.first_password'),
            'permissions' => __('merchant.staff.permissions'),
        ];
    }

    public function render(): View
    {
        return view('livewire.merchant.staff-form', ['permissionList' => MerchantPermission::cases()]);
    }
}
