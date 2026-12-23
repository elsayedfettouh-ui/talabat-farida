<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Support\HomePicks;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Picks how many products the home page's "new" section shows, from 4, 8, 12 or 16, in
 * /admin/content/home with its own save (docs/15-pre-launch.md, part 40, D-494).
 */
class HomeNewCount extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    public int $count = 8;

    public function mount(): void
    {
        $this->count = HomePicks::newCount();
    }

    public function save(): void
    {
        if (! in_array($this->count, HomePicks::NEW_COUNTS, true)) {
            $this->addError('count', __('admin.new_count.invalid'));

            return;
        }

        $before = HomePicks::newCount();
        if ($before === $this->count && HomePicks::newCountPicked() !== null) {
            $this->resetErrorBag();
            $this->dispatch('toast', message: __('admin.saved'));

            return;
        }

        DB::transaction(function () use ($before) {
            HomePicks::saveNewCount($this->count);
            if ($before !== $this->count) {
                Audit::record('content.new_count', 'content', [__('admin.new_count.title') => [$before, $this->count]]);
            }
        });

        $this->resetErrorBag();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function render(): View
    {
        return view('livewire.admin.home-new-count', ['counts' => HomePicks::NEW_COUNTS]);
    }
}
