<?php

namespace App\Admin;

use RuntimeException;

/** The record is no longer in the state the button expects (docs/08-admin.md, part 6). Nothing was changed. */
final class StaleState extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('admin.stale'));
    }
}
