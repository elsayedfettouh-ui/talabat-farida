{{-- Previous / next pager for panel tables, 20 rows a page (D-109). --}}
@if ($paginator->hasPages())
    <nav class="ppager" aria-label="{{ __('admin.pager.label') }}">
        <button class="btn line" type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage())>{{ __('admin.pager.prev') }}</button>
        <span>{{ __('admin.pager.page', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
        <button class="btn line" type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages())>{{ __('admin.pager.next') }}</button>
    </nav>
@endif
