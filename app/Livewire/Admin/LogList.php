<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Admin;
use App\Models\AdminLog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The audit log, newest first, to read only (docs/08-admin.md, part 2.11, D-107). */
class LogList extends Component
{
    use AdminScreen;
    use PanelTable;

    public const NEEDS = 'primary';

    #[Url(except: '')]
    public string $admin = '';

    #[Url(except: '')]
    public string $group = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function render(): View
    {
        // Days are Cairo days (D-136, docs/14-egypt.md).
        $date = fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value, config('app.display_timezone')) : null;

        $logs = AdminLog::query()
            ->with('admin')
            ->when($this->admin !== '', fn ($q) => $q->where('admin_id', (int) $this->admin))
            ->when(array_key_exists($this->group, __('admin.logs.groups')), fn ($q) => $q->where('action', 'like', $this->group.'.%'))
            ->when($date($this->from), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()->utc()))
            ->when($date($this->to), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()->utc()))
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.log-list', [
            'logs' => $logs,
            'admins' => Admin::withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
