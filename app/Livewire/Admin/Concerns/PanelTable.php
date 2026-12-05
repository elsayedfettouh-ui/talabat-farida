<?php

namespace App\Livewire\Admin\Concerns;

use Livewire\WithPagination;

/** Pager and search reset shared by the panel tables (D-109). */
trait PanelTable
{
    use WithPagination;

    public const PER_PAGE = 20;

    public function paginationView(): string
    {
        return 'panel.pagination';
    }

    public function updated(string $property): void
    {
        if ($property !== 'paginators') {
            $this->resetPage();
        }
    }
}
