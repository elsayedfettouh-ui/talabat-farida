<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Category;
use App\Support\Art;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Categories, one level (docs/08-admin.md, part 2.9, D-047, D-102). A category
 * with any product cannot be deleted until its products move.
 */
class Categories extends Component
{
    use AdminScreen;

    public const NEEDS = 'store';

    public ?int $editing = null;

    public string $name = '';

    /** For the English pages (docs/15-pre-launch.md, part 54, D-540); empty shows the Arabic name. */
    public string $name_en = '';

    public string $slug = '';

    public string $art = '';

    public string $sort_order = '';

    /** True once the slug was typed by hand, so the name stops filling it. */
    public bool $slugTouched = false;

    public function mount(): void
    {
        $this->startNew();
    }

    public function startNew(): void
    {
        $this->editing = null;
        $this->name = $this->name_en = $this->slug = $this->art = '';
        $this->sort_order = (string) ((int) Category::max('sort_order') + 1);
        $this->slugTouched = false;
        $this->resetErrorBag();
    }

    public function edit(int $id): void
    {
        $category = Category::query()->findOrFail($id);
        $this->editing = $category->id;
        $this->name = $category->name;
        $this->name_en = (string) $category->name_en;
        $this->slug = $category->slug;
        $this->art = (string) $category->art;
        $this->sort_order = (string) $category->sort_order;
        $this->slugTouched = true;
        $this->resetErrorBag();
    }

    public function updatedName(): void
    {
        if (! $this->slugTouched) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugTouched = true;
    }

    public function save(): void
    {
        $this->slug = strtolower(trim($this->slug));
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'slug' => ['required', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($this->editing)],
            'art' => ['nullable', Rule::in(array_keys(Art::SHAPES))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ], [
            // The link of a category in the trash stays taken (docs/15-pre-launch.md, part 33).
            'slug.unique' => Category::onlyTrashed()->where('slug', $this->slug)->exists() ? __('trash.slug_in_trash') : __('validation.unique', ['attribute' => __('admin.categories.slug')]),
        ], [
            'name' => __('admin.categories.name'),
            'name_en' => __('admin.categories.name_en'),
            'slug' => __('admin.categories.slug'),
            'art' => __('admin.categories.art'),
            'sort_order' => __('admin.categories.order'),
        ]);

        $values = ['name' => trim($this->name), 'name_en' => trim($this->name_en) ?: null, 'slug' => $this->slug, 'art' => $this->art ?: null, 'sort_order' => (int) $this->sort_order];

        DB::transaction(function () use ($values) {
            if ($this->editing) {
                $category = Category::query()->lockForUpdate()->findOrFail($this->editing);
                $changes = [];
                foreach ($values as $field => $value) {
                    if ((string) $category->{$field} !== (string) $value) {
                        $changes[__('admin.categories.'.($field === 'sort_order' ? 'order' : $field))] = [$category->{$field}, $value];
                    }
                }
                $category->update($values);
                if ($changes) {
                    Audit::record('category.update', $category, $changes);
                }
            } else {
                $category = Category::create($values);
                Audit::record('category.create', $category, [__('admin.categories.name') => [null, $category->name]]);
            }
        });

        $this->startNew();
        $this->dispatch('toast', message: __('admin.saved'));
    }

    public function delete(int $id): void
    {
        $this->resetErrorBag();
        DB::transaction(function () use ($id) {
            $category = Category::query()->lockForUpdate()->findOrFail($id);
            $count = $category->products()->count();
            if ($count > 0) {
                $this->addError('delete', __('admin.categories.has_products', ['count' => $count]));

                return;
            }
            $category->delete();
            Audit::record('category.delete', $category, [__('admin.categories.name') => [$category->name, null]]);
            $this->dispatch('toast', message: __('admin.categories.deleted'));
        });
        if ($this->editing === $id) {
            $this->startNew();
        }
    }

    public function render(): View
    {
        return view('livewire.admin.categories', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->orderBy('id')->get(),
            'arts' => array_keys(Art::SHAPES),
        ]);
    }
}
