<?php

namespace App\Livewire\Admin;

use App\Enums\MerchantStatus;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Merchant;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Merchants by status, with search (docs/08-admin.md, part 2.2). The owner's store is not listed. */
class MerchantList extends Component
{
    use PanelTable;

    #[Url]
    public string $status = 'pending';

    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $status = MerchantStatus::tryFrom($this->status) ?? MerchantStatus::Pending;
        $base = Merchant::query()->where('is_owner', false);

        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $merchants = (clone $base)
            ->where('status', $status)
            ->when(trim($this->q) !== '', function ($query) {
                $term = '%'.trim($this->q).'%';
                $query->where(fn ($q) => $q->where('trade_name', 'like', $term)->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderBy('created_at', $status === MerchantStatus::Pending ? 'asc' : 'desc')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.merchant-list', [
            'current' => $status,
            'counts' => $counts,
            'merchants' => $merchants,
        ]);
    }
}
