<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Admin;
use App\Notifications\Inbox;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * The staff accounts of the admin panel, for the super admin only (docs/08-admin.md, part 6.1, D-509).
 * Deleting is a soft delete: the account is signed out on its next request, and its name stays in the log.
 */
class StaffList extends Component
{
    use AdminScreen;

    public const NEEDS = 'primary';

    public function delete(int $id): void
    {
        $staff = Admin::query()->where('is_primary', false)->find($id);
        if (! $staff) {
            return;
        }
        DB::transaction(function () use ($staff) {
            $staff->delete();
            Audit::record('staff.delete', $staff, [__('admin.staff.name') => [$staff->name, null]]);
        });
        Inbox::forget($staff);
        $this->dispatch('toast', message: __('admin.staff.deleted', ['name' => $staff->name]));
    }

    public function render(): View
    {
        return view('livewire.admin.staff-list', [
            'staff' => Admin::query()->where('is_primary', false)->orderBy('name')->orderBy('id')->get(),
        ]);
    }
}
