<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Enums\AdminPermission;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Add a staff account of the admin panel or change it (docs/08-admin.md, part 6.1, D-509).
 * A new account and a reset password both start with a first password the staff member must
 * change; a reset also signs out the account's open sessions. Every action is logged.
 */
class StaffForm extends Component
{
    use AdminScreen;

    public const NEEDS = 'primary';

    #[Locked]
    public ?int $staffId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    /** @var list<string> */
    public array $permissions = [];

    public string $new_password = '';

    public function mount(?Admin $staff = null): void
    {
        if ($staff?->exists) {
            abort_if($staff->is_primary, 404);
            $this->staffId = $staff->id;
            $this->name = $staff->name;
            $this->email = $staff->email;
            $this->permissions = $staff->permissions ?? [];
        }
    }

    public function save()
    {
        $staff = $this->staffId ? $this->staff() : null;
        $this->name = trim($this->name);
        $this->email = mb_strtolower(trim($this->email));

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:191', Rule::unique('admins', 'email')->ignore($staff?->id)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => [Rule::enum(AdminPermission::class)],
        ];
        if (! $staff) {
            $rules['password'] = ['required', Password::min(8)->letters()->numbers()];
        }
        $this->validate($rules, [
            // The email of a deleted account stays taken, so the log keeps one person per email.
            'email.unique' => Admin::onlyTrashed()->where('email', $this->email)->exists()
                ? __('admin.staff.email_deleted') : __('validation.unique', ['attribute' => __('admin.staff.email')]),
        ], [
            'name' => __('admin.staff.name'),
            'email' => __('admin.staff.email'),
            'password' => __('admin.staff.first_password'),
            'permissions' => __('admin.staff.permissions'),
        ]);

        $values = [
            'name' => $this->name,
            'email' => $this->email,
            'permissions' => array_values(array_intersect(array_column(AdminPermission::cases(), 'value'), $this->permissions)),
        ];
        DB::transaction(function () use ($staff, $values) {
            if ($staff) {
                $before = $this->row($staff);
                $staff->fill($values)->save();
                $changes = [];
                foreach ($this->row($staff) as $label => $new) {
                    if ($before[$label] !== $new) {
                        $changes[$label] = [$before[$label], $new];
                    }
                }
                if ($changes) {
                    Audit::record('staff.update', $staff, $changes);
                }

                return;
            }
            $staff = new Admin($values + ['password' => $this->password]);
            $staff->forceFill(['is_primary' => false, 'must_change_password' => true])->save();
            Audit::record('staff.create', $staff, array_map(fn ($new) => [null, $new], $this->row($staff)));
        });

        session()->flash('toast', $staff ? __('admin.saved') : __('admin.staff.added_toast', ['name' => $values['name']]));

        return $this->redirect(route('admin.staff'));
    }

    /** A new first password; the staff member changes it on the next sign-in. */
    public function resetPassword(): void
    {
        $staff = $this->staff();
        $this->validate(['new_password' => ['required', Password::min(8)->letters()->numbers()]], [], ['new_password' => __('admin.staff.new_password')]);

        DB::transaction(function () use ($staff) {
            // A new password hash signs out the account's open sessions (auth.session).
            $staff->forceFill(['password' => $this->new_password, 'must_change_password' => true, 'remember_token' => null])->save();
            Audit::record('staff.reset', $staff, [$staff->name => [null, __('admin.staff.new_password')]]);
        });

        $this->new_password = '';
        $this->dispatch('toast', message: __('admin.staff.reset_done', ['name' => $staff->name]));
    }

    /** Signed out on its next request, and cannot sign in until it is let back in. */
    public function suspend(): void
    {
        $this->setSuspended(true);
    }

    public function reactivate(): void
    {
        $this->setSuspended(false);
    }

    private function setSuspended(bool $suspend): void
    {
        $staff = $this->staff();
        if (($staff->suspended_at !== null) !== $suspend) {
            DB::transaction(function () use ($staff, $suspend) {
                $staff->forceFill(['suspended_at' => $suspend ? now() : null])->save();
                $status = [__('admin.staff.status.active'), __('admin.staff.status.suspended')];
                Audit::record($suspend ? 'staff.suspend' : 'staff.reactivate', $staff, [$staff->name => $suspend ? $status : array_reverse($status)]);
            });
        }
        $this->dispatch('toast', message: __($suspend ? 'admin.staff.suspended_toast' : 'admin.staff.reactivated_toast', ['name' => $staff->name]));
    }

    private function staff(): Admin
    {
        return Admin::query()->where('is_primary', false)->find($this->staffId) ?? abort(404);
    }

    /** @return array<string, string> label => value, as the log shows it. */
    private function row(Admin $staff): array
    {
        return [
            __('admin.staff.name') => $staff->name,
            __('admin.staff.email') => $staff->email,
            __('admin.staff.permissions') => self::areas($staff),
        ];
    }

    /** The account's permissions by name, e.g. "الطلبات، المالية". */
    public static function areas(Admin $staff): string
    {
        return implode('، ', array_map(fn (string $p) => __('admin.staff.areas.'.$p), $staff->permissions ?? []));
    }

    public function render(): View
    {
        return view('livewire.admin.staff-form', [
            'permissionList' => AdminPermission::cases(),
            'account' => $this->staffId ? $this->staff() : null,
        ]);
    }
}
