<?php

namespace App\Livewire\Merchant;

use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\MerchantOrder;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The merchant's own shipments by status, with search by order number (docs/06-orders.md, part 10). */
class OrderList extends Component
{
    use MerchantScreen;
    use PanelTable;

    #[Url]
    public string $tab = 'confirmed';

    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $user = $this->user('orders');
        // Merchants never see a "new" shipment: it reaches them once confirmed (docs/15-pre-launch.md, part 20.5, D-412).
        $tab = S::tryFrom($this->tab);
        $tab = $tab === null || $tab === S::New ? S::Confirmed : $tab;
        $number = preg_replace('/\D/', '', Digits::western($this->q));

        $mine = MerchantOrder::query()->shownToMerchant()->where('merchant_id', $user->merchant_id);

        return view('livewire.merchant.order-list', [
            'current' => $tab,
            'counts' => (clone $mine)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'parts' => $mine
                ->with('order:id,number,city,created_at')
                ->withSum('items as pieces', 'qty')
                ->where('status', $tab)
                ->when($number !== '', fn ($q) => $q->whereHas('order', fn ($o) => $o->where('number', (int) $number)))
                ->latest('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
