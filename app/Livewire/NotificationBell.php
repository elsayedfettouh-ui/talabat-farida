<?php

namespace App\Livewire;

use App\Notifications\Inbox;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The bell in the header of each area (docs/15-pre-launch.md, part 9.3, D-251): the unread
 * count, refreshed every minute (D-252), and a menu of the latest ones. Opening the menu
 * changes nothing; a notification is read when opened (D-256). Livewire requests do not pass
 * the admin idle timeout, so the refresh never keeps an admin signed in (D-090).
 */
class NotificationBell extends Component
{
    #[Locked]
    public string $area = 'account';

    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function readAll(): void
    {
        if ($user = Inbox::user($this->area)) {
            Inbox::readAll($user);
        }
    }

    public function render(): View
    {
        $user = Inbox::user($this->area);
        $count = $user ? Inbox::of($user)->whereNull('read_at')->count() : 0;

        return view('livewire.notification-bell', [
            'signedIn' => $user !== null,
            'count' => $count,
            'items' => $user && $this->open ? Inbox::of($user)->limit(Inbox::MENU)->get() : collect(),
        ]);
    }
}
