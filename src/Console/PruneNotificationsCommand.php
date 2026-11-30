<?php

namespace HoangPhamDev\SimpleAdminGenerator\Console;

use HoangPhamDev\SimpleAdminGenerator\Services\AdminNotifications;
use Illuminate\Console\Command;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'sag:notifications:prune
        {--days= : Delete notifications older than this many days}
        {--read-only : Delete only notifications that have been read}';

    protected $description = 'Permanently delete old admin notifications';

    public function handle(AdminNotifications $notifications): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($days === false) {
            $this->error('The --days option must be a positive integer.');

            return self::FAILURE;
        }

        $deleted = $notifications->prune($days, readOnly: (bool) $this->option('read-only'));
        $this->info("Deleted {$deleted} notifications.");

        return self::SUCCESS;
    }
}
