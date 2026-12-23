<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Row actions in the admin tables are text links, and deleting is red (docs/18-panels-redesign.md, part 10, D-320). */
class AdminRowActionsTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_category_rows_edit_and_delete_with_links(): void
    {
        $this->signIn();
        $html = $this->get('/admin/categories')->assertOk()->getContent();

        $this->assertStringContainsString('class="link danger" type="button" wire:click="delete(', $html);
        $this->assertStringNotContainsString('class="btn line small" type="button" wire:click="delete(', $html);
    }

    public function test_the_report_table_is_marked_for_its_fixed_first_column(): void
    {
        $this->signIn();

        $this->get('/admin/reports')->assertOk()->assertSee('class="ptable report"', false);
    }
}
