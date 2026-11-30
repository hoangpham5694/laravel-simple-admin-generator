<?php

namespace HoangPhamDev\SimpleAdminGenerator\Services;

use HoangPhamDev\SimpleAdminGenerator\Models\Admin;
use HoangPhamDev\SimpleAdminGenerator\Notifications\AdminNotification;

class AdminNotificationSender
{
    public function sendToAll(AdminNotification $notification): void
    {
        foreach (Admin::query()->lazyById() as $admin) {
            $admin->notify($notification);
        }
    }

    public function sendToSuperUsers(AdminNotification $notification): void
    {
        foreach (Admin::query()->where('is_super_user', true)->lazyById() as $admin) {
            $admin->notify($notification);
        }
    }

    public function sendToAdmin(int $adminId, AdminNotification $notification): void
    {
        Admin::query()->findOrFail($adminId)->notify($notification);
    }
}
