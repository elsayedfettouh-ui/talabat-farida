<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Category;
use App\Support\HomePicks;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Picks the category of the home page's essentials section in /admin/content/home, with its own save
 * (docs/15-pre-launch.md, part 39, D-493). The section's title stays a text the super admin writes.
 */
class HomeCategory extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    public ?int $categoryId = null;

    public function mount(): void
    {
        $this->categoryId = $this->saved();
    }

    public function save(): void
    {
        $id = (int) $this->categoryId;
        if (! Category::query()->whereKey($id)->exists()) {
            $this->addError('categoryId', __('admin.essentials.invalid'));

            return;
        }

        $before = $this->saved();
        if ($before === $id) {
            $this->resetErrorBag();
            $this->dispatch('toast', message: __('admin.saved'));

            return;
        }

        DB::transaction(function () use ($before, $id) {
            HomePicks::saveEssentials($id);
            Audit::record('content.essentials', 'content', [__('admin.essentials.title') => [$this->name($before), $this->name($id)]]);
        });

        $this->resetErrorBag();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function render(): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $saved = $this->saved();

        return view('livewire.admin.home-category', [
            'categories' => $categories,
            // The saved category was deleted: the section is hidden until another is picked.
            'deleted' => $saved !== null && ! $categories->contains('id', $saved),
        ]);
    }

    /** The saved category id, or the one behind the slug in resources/mock/home.php until a pick is saved. */
    private function saved(): ?int
    {
        return HomePicks::essentialsId() ?? Category::query()->where('slug', HomePicks::essentialsSlug())->value('id');
    }

    private function name(?int $id): string
    {
        return $id === null ? '—' : (Category::withTrashed()->whereKey($id)->value('name') ?? '#'.$id);
    }
}
