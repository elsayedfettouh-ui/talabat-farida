<?php

namespace App\Http\Controllers;

use App\Enums\MerchantStatus;
use App\Notifications\Inbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The notifications page of each area, and the link of one notification (docs/15-pre-launch.md,
 * part 9). Opening a notification marks it read and goes to its page (D-256); one that is not
 * this account's, or that its permissions no longer show, answers 404.
 */
class NotificationController extends Controller
{
    public function index(string $area): View|RedirectResponse
    {
        $user = Inbox::user($area);
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        $title = __('notifications.title');

        return match ($area) {
            'admin' => view('panel.admin.screen', ['title' => $title, 'component' => 'notification-list', 'params' => ['area' => $area]]),
            // A store that is not approved has no sidebar yet, like its status page (D-086).
            'merchant' => $user->merchant->status === MerchantStatus::Approved
                ? view('panel.merchant.screen', ['title' => $title, 'component' => 'notification-list', 'params' => ['area' => $area]])
                : view('panel.merchant.page', ['title' => 'notifications.title', 'component' => 'notification-list', 'params' => ['area' => $area]]),
            default => view('pages.account.notifications'),
        };
    }

    /** The area comes from the route's defaults; route values reach the method by position, so read it by name. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $user = Inbox::user((string) $request->route('area'));
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        $notification = Inbox::of($user)->whereKey($id)->firstOrFail();
        if (! $notification->read_at) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return redirect()->to(url($notification->data['url']));
    }
}
