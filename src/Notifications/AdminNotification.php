<?php

namespace HoangPhamDev\SimpleAdminGenerator\Notifications;

use Illuminate\Notifications\Notification;

class AdminNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $routeName,
        public readonly array $routeParameters = [],
    ) {
        route($this->routeName, $this->routeParameters, false);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return self::class;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'route_name' => $this->routeName,
            'route_parameters' => $this->routeParameters,
        ];
    }
}
