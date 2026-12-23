<?php

namespace App\Livewire\Admin;

use App\Content\Content;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\ContentVersion;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** The editable store texts, with their last version (docs/15-pre-launch.md, part 13.3). */
class ContentList extends Component
{
    use AdminScreen;

    public const NEEDS = 'shop';

    public function render(): View
    {
        $latest = ContentVersion::query()
            ->with('admin:id,name')
            ->whereIn('id', ContentVersion::query()->selectRaw('max(id)')->groupBy('key'))
            ->get()
            ->keyBy('key');

        return view('livewire.admin.content-list', ['keys' => array_keys(Content::PAGES), 'latest' => $latest]);
    }
}
