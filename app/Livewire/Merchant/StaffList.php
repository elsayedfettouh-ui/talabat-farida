<?php

namespace App\Livewire\Merchant;

use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\MerchantUser;
use App\Notifications\Inbox;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The merchant's staff, for its own account only (docs/13-merchant.md, part 3.7, D-119).
 * Deleting is a soft delete: the account is signed out on its next request.
 */
class StaffList extends Component
{
    use MerchantScreen;

    public function delete(int $id): void
    {
        $owner = $this->user('primary');
        $staff = MerchantUser::query()->where('merchant_id', $owner->merchant_id)->where('is_primary', false)->find($id);
        if ($staff) {
            $staff->delete();
            Inbox::forget($staff);
            $this->dispatch('toast', message: __('merchant.staff.deleted', ['name' => $staff->name]));
        }
    }

    public function render(): View
    {
        $owner = $this->user('primary');

        return view('livewire.merchant.staff-list', [
            'staff' => MerchantUser::query()->where('merchant_id', $owner->merchant_id)->where('is_primary', false)->orderBy('name')->get(),
        ]);
    }
}
