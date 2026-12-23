<?php

namespace App\Livewire\Admin\Concerns;

use App\Http\Middleware\AdminCan;

/**
 * Every admin panel component checks its permission again on each request, buttons included
 * (docs/08-admin.md, part 6.1, D-509). The component names it in NEEDS.
 */
trait AdminScreen
{
    public function bootAdminScreen(): void
    {
        AdminCan::check(static::NEEDS);
    }
}
