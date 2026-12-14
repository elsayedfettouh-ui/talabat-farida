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
}
