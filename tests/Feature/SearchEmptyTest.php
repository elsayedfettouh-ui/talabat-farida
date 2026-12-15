<?php

namespace Tests\Feature;

use App\Livewire\CatalogListing;
use Livewire\Livewire;
use Tests\TestCase;

/** The search page with no results, and the reset button only when a filter is on (D-305, docs/17-redesign.md, part 9). */
class SearchEmptyTest extends TestCase
{
    public function test_a_search_with_no_results_names_the_word_and_links_the_categories(): void
    {
        $this->get('/search?q=zzzz')->assertOk()
            ->assertSee('لا توجد نتائج لـ «zzzz».')
            ->assertSee(__('store.listing.try_other'))
            ->assertSee(url('/c/cook'), false)
            ->assertDontSee(__('store.listing.reset'))
            ->assertDontSee(__('store.listing.none'))
            ->assertDontSee('id="sort"', false);
    }

    public function test_the_reset_button_shows_only_when_a_filter_is_on(): void
    {
        Livewire::test(CatalogListing::class, ['title' => 'بحث', 'query' => 'zzzz'])
            ->assertDontSee(__('store.listing.reset'))
            ->set('available', true)
            ->assertSee(__('store.listing.reset'))
            ->call('resetFilters')
            ->assertDontSee(__('store.listing.reset'));
    }

    public function test_a_category_with_no_match_keeps_the_old_message(): void
    {
        Livewire::test(CatalogListing::class, ['title' => 'أدوات الطبخ', 'category' => 'cook'])
            ->set('max', 1)
            ->assertSee(__('store.listing.none'))
            ->assertSee(__('store.listing.reset'))
            ->assertDontSee(__('store.listing.try_other'));
    }

    public function test_results_keep_the_sort(): void
    {
        $this->get('/search?q=قدر')->assertOk()->assertSee('id="sort"', false)->assertDontSee(__('store.listing.try_other'));
    }

    /** BUG-011 (docs/10-testing.md): broken UTF-8 or a list in ?q used to end in a 500. */
    public function test_broken_search_text_never_ends_in_an_error(): void
    {
        // Only broken bytes: no search left, so back to the home page like an empty search.
        $this->get('/search?q=%D8')->assertRedirect(route('home'));
        $this->get('/search?q%5B%5D=x')->assertRedirect(route('home'));

        // The good letters stay and are searched; the broken byte is dropped.
        $this->get('/search?q=%D9%82%D8%AF%D8%B1%FF')->assertOk()
            ->assertSee(__('store.listing.search', ['q' => 'قدر']))
            ->assertSee('id="sort"', false);
    }
}
