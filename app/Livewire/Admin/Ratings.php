<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\ProductRating;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Buyers' ratings, shown in the store only once approved (docs/15-pre-launch.md, part 30, D-462).
 * A decided rating can be decided again: publish a rejected one, or take a published one down.
 */
class Ratings extends Component
{
    use AdminScreen;
    use WithPagination;

    public const NEEDS = 'review';

    #[Url(except: ProductRating::PENDING)]
    public string $tab = ProductRating::PENDING;

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, [ProductRating::PENDING, ProductRating::APPROVED, ProductRating::REJECTED], true) ? $this->tab : ProductRating::PENDING;
        $this->resetPage();
    }

    public function approve(int $id): void
    {
        $this->decide($id, ProductRating::APPROVED, 'rating.approve', 'ratings.admin.approved');
    }

    public function reject(int $id): void
    {
        $this->decide($id, ProductRating::REJECTED, 'rating.reject', 'ratings.admin.rejected');
    }

    private function decide(int $id, string $status, string $action, string $done): void
    {
        $changed = DB::transaction(function () use ($id, $status, $action) {
            $rating = ProductRating::query()->with('product')->whereKey($id)->lockForUpdate()->first();
            if (! $rating || $rating->status === $status) {
                return false;
            }
            $rating->forceFill(['status' => $status, 'admin_id' => Auth::guard('admin')->id(), 'decided_at' => now()])->save();
            Audit::record($action, $rating->product, [__('ratings.admin.stars') => [null, $rating->stars]], $rating->comment);

            return true;
        });
        $this->dispatch('toast', message: __($changed ? $done : 'ratings.admin.stale'));
    }

    public function render(): View
    {
        return view('livewire.admin.ratings', [
            'ratings' => ProductRating::query()->where('status', $this->tab)
                ->with(['product:id,name,deleted_at', 'order:id,number', 'admin:id,name'])
                ->orderBy($this->tab === ProductRating::PENDING ? 'id' : 'decided_at', $this->tab === ProductRating::PENDING ? 'asc' : 'desc')
                ->paginate(30),
            'counts' => ProductRating::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
