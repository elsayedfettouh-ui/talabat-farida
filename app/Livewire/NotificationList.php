<?php

namespace App\Livewire;

use App\Notifications\Inbox;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** The "notifications" page of an area, 20 to a page (docs/15-pre-launch.md, part 9.3). */
class NotificationList extends Component
{
    use WithPagination;

    #[Locked]
    public string $area = 'account';

    public function readAll(): void
    {
        $user = Inbox::user($this->area);
        abort_unless($user, 403);
        Inbox::readAll($user);
        $this->dispatch('toast', message: __('notifications.read_done'));
    }

    public function render(): View
    {
        $user = Inbox::user($this->area);
        abort_unless($user, 403);

        return view('livewire.notification-list', [
            'items' => Inbox::of($user)->paginate(Inbox::PER_PAGE),
            'unread' => Inbox::of($user)->whereNull('read_at')->exists(),
        ]);
    }
}
