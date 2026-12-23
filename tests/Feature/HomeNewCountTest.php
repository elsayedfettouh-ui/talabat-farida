<?php

namespace Tests\Feature;

use App\Livewire\Admin\HomeNewCount;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Support\HomePicks;
use Livewire\Livewire;
use Tests\TestCase;

/** How many products the home page's "new" section shows (docs/15-pre-launch.md, part 40, D-494). */
class HomeNewCountTest extends TestCase
{
    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_without_a_pick_the_section_shows_the_number_in_the_file(): void
    {
        $file = (require resource_path('mock/home.php'))['new_count'];

        $this->assertCount($file, $this->get('/')->assertOk()->viewData('newest'));
    }

    public function test_the_picked_number_shows_and_essentials_skips_those_products(): void
    {
        HomePicks::saveNewCount(4);

        $response = $this->get('/')->assertOk();
        $newest = array_map(fn ($p) => $p->sku, $response->viewData('newest'));
        $this->assertCount(4, $newest);
        foreach ($response->viewData('essentials') as $product) {
            $this->assertNotContains($product->sku, $newest);
        }
    }

    public function test_the_admin_picks_the_number(): void
    {
        $this->signIn();

        $this->get('/admin/content/home')->assertOk()->assertSee(__('admin.new_count.title'));

        Livewire::test(HomeNewCount::class)
            ->assertSet('count', 8)
            ->set('count', 7)->call('save')->assertHasErrors('count')
            ->set('count', 12)->call('save')->assertHasNoErrors();

        $this->assertSame(12, HomePicks::newCount());
        $log = AdminLog::where('action', 'content.new_count')->sole();
        $this->assertSame([8, 12], array_values($log->changes)[0]);

        // Saving the same number again writes no second log row.
        Livewire::test(HomeNewCount::class)->assertSet('count', 12)->call('save');
        $this->assertSame(1, AdminLog::where('action', 'content.new_count')->count());
    }
}
