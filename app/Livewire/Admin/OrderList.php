<?php

namespace App\Livewire\Admin;

use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * All orders, the store's own products included (docs/06-orders.md, part 9, D-133).
 * Tabs: "has new", "has shipped", delivered (nothing left on the way), all cancelled, has a return.
 */
class OrderList extends Component
{
    use AdminScreen;
    use PanelTable;

    public const NEEDS = 'orders';

    // "pending": waiting for the store to confirm with the buyer; "new": confirmed, not shipped yet (docs/15-pre-launch.md, part 20.3).
    public const TABS = ['all', 'pending', 'new', 'ready', 'shipped', 'delivered', 'cancelled', 'returned'];

    #[Url(except: 'all')]
    public string $tab = 'all';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $merchant = '';

    public function render(): View
    {
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'all';
        $term = trim(Digits::western($this->q));
        $has = fn (Builder $q, S ...$statuses) => $q->whereHas('merchantOrders', fn ($m) => $m->whereIn('status', $statuses));
        $lacks = fn (Builder $q, S ...$statuses) => $q->whereDoesntHave('merchantOrders', fn ($m) => $m->whereIn('status', $statuses));

        $orders = Order::query()
            ->with('merchantOrders:id,order_id,status')
            ->withCount('merchantOrders')
            ->when($tab === 'pending', fn ($q) => $has($q->shownToMerchants(), S::New))
            ->when($tab === 'new', fn ($q) => $has($q->shownToMerchants(), S::Confirmed))
            ->when($tab === 'ready', fn ($q) => $has($q->shownToMerchants(), S::Ready))
            ->when($tab === 'shipped', fn ($q) => $has($q, S::Shipped))
            ->when($tab === 'delivered', fn ($q) => $lacks($has($q, S::Delivered), S::New, S::Confirmed, S::Ready, S::Shipped))
            ->when($tab === 'cancelled', fn ($q) => $lacks($q, S::New, S::Confirmed, S::Ready, S::Shipped, S::Delivered, S::Returned))
            ->when($tab === 'returned', fn ($q) => $has($q, S::Returned))
            ->when($term !== '', function (Builder $q) use ($term) {
                $digits = Digits::phone($term);
                $q->where(function (Builder $w) use ($term, $digits) {
                    if (preg_match('/^\d{1,12}$/', $digits)) {
                        $w->where('number', (int) $digits)->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                    $w->orWhere('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.mb_strtolower($term).'%');
                });
            })
            ->when(ctype_digit($this->merchant), fn ($q) => $q->whereHas('merchantOrders', fn ($m) => $m->where('merchant_id', (int) $this->merchant)))
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.order-list', [
            'orders' => $orders,
            'tabs' => self::TABS,
            'current' => $tab,
            // Merchants that have orders, the store first (D-133).
            'merchants' => Merchant::withTrashed()
                ->whereIn('id', MerchantOrder::query()->select('merchant_id'))
                ->orderByDesc('is_owner')->orderBy('trade_name')
                ->get(['id', 'trade_name']),
        ]);
    }
}
