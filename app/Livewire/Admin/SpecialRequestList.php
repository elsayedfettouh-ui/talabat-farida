<?php

namespace App\Livewire\Admin;

use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\SpecialRequest;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** What buyers asked the store to bring from the Gulf, newest first (docs/15-pre-launch.md, part 58, D-548). */
class SpecialRequestList extends Component
{
    use AdminScreen;
    use PanelTable;

    public const NEEDS = 'orders';

    /** Tab => the states in it; "all" has no states. */
    public const TABS = [
        'all' => null,
        'new' => [S::New],
        'open' => [S::Contacted, S::Deposit, S::Bought, S::Arrived],
        'delivered' => [S::Delivered],
        'cancelled' => [S::Cancelled],
    ];

    #[Url(except: 'all')]
    public string $tab = 'all';

    #[Url(except: '')]
    public string $q = '';

    public function render(): View
    {
        $tab = array_key_exists($this->tab, self::TABS) ? $this->tab : 'all';
        $term = trim(Digits::western($this->q));

        return view('livewire.admin.special-request-list', [
            'tabs' => array_keys(self::TABS),
            'current' => $tab,
            'counts' => SpecialRequest::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'requests' => SpecialRequest::query()
                ->when(self::TABS[$tab], fn (Builder $q, array $states) => $q->whereIn('status', $states))
                ->when($term !== '', function (Builder $q) use ($term) {
                    $digits = Digits::phone($term);
                    $q->where(function (Builder $w) use ($term, $digits) {
                        if (preg_match('/^\d{1,12}$/', $digits)) {
                            $w->where('number', (int) $digits)->orWhere('phone', 'like', '%'.$digits.'%');
                        }
                        $w->orWhere('name', 'like', '%'.$term.'%')->orWhere('item', 'like', '%'.$term.'%');
                    });
                })
                ->latest('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
