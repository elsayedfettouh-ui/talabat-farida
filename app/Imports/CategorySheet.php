<?php

namespace App\Imports;

use App\Admin\Audit;
use App\Models\Category;
use App\Support\Art;

/**
 * Categories (docs/15-pre-launch.md, part 11.4): a new slug makes a category at the end of the
 * order, a known one updates its name and picture. The order and deleting stay on the page.
 */
final class CategorySheet extends Sheet
{
    /** @var array<int, array{category: ?Category, values: array<string, mixed>}> */
    private array $plan = [];

    public function type(): string
    {
        return 'categories';
    }

    public function keys(): array
    {
        return ['name', 'slug', 'art'];
    }

    public function lists(): array
    {
        return ['art' => array_keys(Art::SHAPES)];
    }

    public function current(): array
    {
        return Category::query()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Category $c) => ['name' => $c->name, 'slug' => $c->slug, 'art' => (string) $c->art])->all();
    }

    public function check(array $rows): array
    {
        $this->errors = $this->plan = [];
        $all = Category::withTrashed()->get()->keyBy('slug');
        $seen = [];

        foreach ($rows as $r => $row) {
            $name = $row['name'];
            $slug = strtolower($row['slug']);
            if ($name === '') {
                $this->fail($r, 'name', __('import.errors.required'));
            } elseif (self::length($name) > 100) {
                $this->fail($r, 'name', __('import.errors.max', ['max' => 100]));
            }
            if ($slug === '') {
                $this->fail($r, 'slug', __('import.errors.required'));
            } elseif (strlen($slug) > 100 || ! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
                $this->fail($r, 'slug', __('import.errors.slug'));
            } elseif (isset($seen[$slug])) {
                $this->fail($r, 'slug', __('import.errors.twice', ['row' => $seen[$slug]]));
            } elseif ($all->get($slug)?->trashed()) {
                $this->fail($r, 'slug', __('import.errors.slug_deleted'));
            }
            $seen[$slug] ??= $r;
            if ($row['art'] !== '' && ! array_key_exists($row['art'], Art::SHAPES)) {
                $this->fail($r, 'art', __('import.pick'));
            }

            $this->plan[$r] = ['category' => $all->get($slug), 'values' => ['name' => $name, 'slug' => $slug, 'art' => $row['art'] ?: null]];
        }

        return $this->errors;
    }

    public function save(): array
    {
        $counts = ['created' => 0, 'updated' => 0, 'same' => 0];
        $order = (int) Category::withTrashed()->max('sort_order');
        foreach ($this->plan as ['category' => $category, 'values' => $values]) {
            if (! $category) {
                $category = Category::create($values + ['sort_order' => ++$order]);
                Audit::record('category.create', $category, [__('admin.categories.name') => [null, $category->name]]);
                $counts['created']++;

                continue;
            }
            $changes = [];
            foreach (['name', 'art'] as $field) {
                if ((string) $category->{$field} !== (string) $values[$field]) {
                    $changes[__('admin.categories.'.$field)] = [$category->{$field}, $values[$field]];
                }
            }
            if ($changes) {
                $category->update(['name' => $values['name'], 'art' => $values['art']]);
                Audit::record('category.update', $category, $changes);
                $counts['updated']++;
            } else {
                $counts['same']++;
            }
        }

        return $counts;
    }
}
