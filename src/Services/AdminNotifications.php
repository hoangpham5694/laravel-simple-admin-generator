<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

use HoangPhamDev\SimpleAdminGenerator\Models\Admin;
use HoangPhamDev\SimpleAdminGenerator\Notifications\AdminNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

class AdminNotifications
{
    public const DROPDOWN_LIMIT = 10;

    public function forAdmin(Admin $admin): MorphMany
    {
        return $admin->notifications()->where('type', AdminNotification::class);
    }

    public function all(): Builder
    {
        return DatabaseNotification::query()->where('type', AdminNotification::class);
    }

    public function destination(DatabaseNotification $notification): ?string
    {
        try {
            return route($notification->data['route_name'], $notification->data['route_parameters'], false);
        } catch (RouteNotFoundException | UrlGenerationException) {
            return null;
        }
    }

    public function prune(int $days, bool $readOnly = false): int
    {
        $expired = $this->all()->where('created_at', '<', now()->subDays($days));
        if ($readOnly) {
            $expired->whereNotNull('read_at');
        }

        $deleted = 0;

        (clone $expired)->select('id')->chunkById(1000, function ($batch) use ($expired, &$deleted) {
            $deleted += (clone $expired)->whereKey($batch->modelKeys())->delete();
        });

        return $deleted;
    }
}
