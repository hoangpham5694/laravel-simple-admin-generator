<?php

namespace HoangPhamDev\SimpleAdminGenerator\Http\Controllers;

use HoangPhamDev\SimpleAdminGenerator\Models\Admin;
use HoangPhamDev\SimpleAdminGenerator\Services\AdminNotifications;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNotificationController
{
    private const PRUNE_DAYS = [1, 3, 7, 30];

    public function open(Request $request, AdminNotifications $notifications, string $notification): RedirectResponse
    {
        $entries = $notifications->forAdmin($request->user('admin'));
        $entry = (clone $entries)->whereKey($notification)->firstOrFail();

        $entries->whereKey($notification)->whereNull('read_at')->update(['read_at' => now()]);

        $destination = $notifications->destination($entry);

        return $destination ? redirect()->to($destination) : back();
    }

    public function markAllRead(Request $request, AdminNotifications $notifications): RedirectResponse
    {
        $this->visibleEntries($request, $notifications)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function deleteRead(Request $request, AdminNotifications $notifications): RedirectResponse
    {
        $this->visibleEntries($request, $notifications)->whereNotNull('read_at')->delete();

        return back();
    }

    private function visibleEntries(Request $request, AdminNotifications $notifications): MorphMany
    {
        $data = validator($request->query(), [
            'ids' => ['required', 'array', 'max:' . AdminNotifications::DROPDOWN_LIMIT],
            'ids.*' => ['required', 'uuid'],
        ])->validate();

        return $notifications->forAdmin($request->user('admin'))->whereKey($data['ids']);
    }

    public function index(AdminNotifications $notifications): View
    {
        $entries = $notifications->all()->latest()->orderByDesc('id')->paginate(25);
        $recipients = Admin::withTrashed()
            ->whereKey($entries->getCollection()->pluck('notifiable_id')->all())
            ->get()->keyBy('id');

        return view('sag::notifications.index', [
            'entries' => $entries,
            'recipients' => $recipients,
            'pruneDays' => self::PRUNE_DAYS,
        ]);
    }

    public function prune(Request $request, AdminNotifications $notifications): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'in:' . implode(',', self::PRUNE_DAYS)],
            'mode' => ['sometimes', 'required', 'in:read,all'],
        ]);

        $deleted = $notifications->prune((int) $data['days'], readOnly: ($data['mode'] ?? 'all') === 'read');

        return redirect()->route('sag.notifications.index')->with('success', "Deleted {$deleted} notifications.");
    }
}
