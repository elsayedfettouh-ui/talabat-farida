<?php

namespace Tests\Feature;

use Illuminate\Foundation\Console\ServeCommand;
use Tests\TestCase;

/** `php artisan serve` on Windows needs TEMP and TMP for uploads (docs/10-testing.md, BUG-009, D-208). */
class LocalServerTest extends TestCase
{
    public function test_artisan_serve_passes_the_temp_folder_to_php(): void
    {
        foreach (['TEMP', 'TMP', 'PATH', 'SYSTEMROOT'] as $name) {
            $this->assertContains($name, ServeCommand::$passthroughVariables);
        }
        $this->assertSame(ServeCommand::$passthroughVariables, array_values(array_unique(ServeCommand::$passthroughVariables)));
    }
}
