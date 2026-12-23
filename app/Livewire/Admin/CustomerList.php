<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Customer;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Buyers, to read only, with search by email or phone (docs/08-admin.md, part 2.10, D-105, docs/14-egypt.md, part 2). */
class CustomerList extends Component
{
    use AdminScreen;
    use PanelTable;

    public const NEEDS = 'customers';

    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $q = trim(Digits::western($this->q));
        $digits = preg_replace('/\D/', '', $q);

        return view('livewire.admin.customer-list', [
            'customers' => Customer::query()
                ->withCount('addresses')
                ->when(str_contains($q, '@') || ($q !== '' && $digits === ''),
                    fn ($query) => $query->where('email', 'like', '%'.mb_strtolower($q).'%'),
                    fn ($query) => $query->when($digits !== '', fn ($p) => $p->where('phone', 'like', '%'.$digits.'%')))
                ->latest()
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
