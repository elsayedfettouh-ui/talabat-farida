<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Buyers, to read only, with search by phone (docs/08-admin.md, part 2.10, D-105). */
class CustomerList extends Component
{
    use PanelTable;

    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $digits = preg_replace('/\D/', '', strtr($this->q, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));

        return view('livewire.admin.customer-list', [
            'customers' => Customer::query()
                ->withCount('addresses')
                ->when($digits !== '', fn ($q) => $q->where('phone', 'like', '%'.$digits.'%'))
                ->latest()
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
