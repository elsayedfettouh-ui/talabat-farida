<?php

namespace Tests\Feature;

use App\Livewire\Admin\HomeCategory;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Support\HomePicks;
use Livewire\Livewire;
use Tests\TestCase;

/** The essentials category the super admin picks for the home page (docs/15-pre-launch.md, part 39, D-493). */
class HomeEssentialsTest extends TestCase
{
    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /** A category other than the one in the file whose products are not all in "new". */
    private function otherCategory(): Category
    {
        $file = (require resource_path('mock/home.php'))['essentials'];

        return Category::query()->where('slug', '!=', $file)->whereHas('products')->orderBy('sort_order')->firstOrFail();
    }

    public function test_without_a_pick_the_section_shows_the_category_in_the_file(): void
    {
        $file = (require resource_path('mock/home.php'))['essentials'];

        $this->assertSame($file, $this->get('/')->assertOk()->viewData('essentialsCategory')?->slug);
    }

    public function test_the_picked_category_shows_and_the_section_hides_when_it_is_deleted(): void
    {
        $category = $this->otherCategory();
        HomePicks::saveEssentials($category->id);

        $response = $this->get('/')->assertOk();
        $this->assertSame($category->slug, $response->viewData('essentialsCategory')?->slug);
        foreach ($response->viewData('essentials') as $product) {
            $this->assertSame($category->slug, $product->category);
        }

        $category->delete();
        $this->app->forgetScopedInstances(); // a new request reads the catalog again
        $response = $this->get('/')->assertOk();
        $this->assertNull($response->viewData('essentialsCategory'));
        $this->assertSame([], $response->viewData('essentials'));
    }

    public function test_the_admin_picks_the_category(): void
    {
        $this->signIn();
        $category = $this->otherCategory();

        $this->get('/admin/content/home')->assertOk()->assertSee(__('admin.essentials.title'));

        Livewire::test(HomeCategory::class)
            ->set('categoryId', 999999)->call('save')->assertHasErrors('categoryId')
            ->set('categoryId', $category->id)->call('save')->assertHasNoErrors();

        $this->assertSame($category->id, HomePicks::essentialsId());
        $log = AdminLog::where('action', 'content.essentials')->sole();
        $this->assertStringContainsString($category->name, json_encode($log->changes, JSON_UNESCAPED_UNICODE));

        // Saving the same category again writes no second log row.
        Livewire::test(HomeCategory::class)->assertSet('categoryId', $category->id)->call('save');
        $this->assertSame(1, AdminLog::where('action', 'content.essentials')->count());
    }

    public function test_a_deleted_category_is_marked_and_cannot_be_saved(): void
    {
        $this->signIn();
        $category = $this->otherCategory();
        HomePicks::saveEssentials($category->id);
        $category->delete();

        Livewire::test(HomeCategory::class)
            ->assertSee(__('admin.essentials.deleted'))
            ->call('save')
            ->assertHasErrors('categoryId');
    }
}
