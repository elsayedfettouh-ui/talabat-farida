{{-- Every error page (docs/10-testing.md, BUG-006, D-172): the frame depends on where it happened. --}}
@php($page = \App\Support\ErrorPage::for($exception->getStatusCode(), request()))
@include($page['store'] ? 'errors.store' : 'errors.panel', $page)
