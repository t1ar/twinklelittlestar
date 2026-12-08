<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupOldNotifications extends Command
{
    protected $signature = 'notifications:cleanup
        {--read-days=30 : Delete read notifications older than this many days}
        {--all-days=90 : Delete all notifications older than this many days}
        {--dry-run : Report how many rows would be deleted without deleting}';

    protected $description = 'Delete old read and expired notifications from the database';

    public function handle(): int
    {
        $readDays = max(1, (int) $this->option('read-days'));
        $allDays = max(1, (int) $this->option('all-days'));

        $readCutoff = now()->subDays($readDays);
        $allCutoff = now()->subDays($allDays);

        $query = DB::table('notifications')->where(function ($q) use ($readCutoff, $allCutoff) {
            $q->where(function ($readQuery) use ($readCutoff) {
                $readQuery->whereNotNull('read_at')
                    ->where('read_at', '<', $readCutoff);
            })->orWhere('created_at', '<', $allCutoff);
        });

        $count = (clone $query)->count();

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$count} notification(s) would be deleted.");

            return self::SUCCESS;
        }

        if ($count === 0) {
            $this->info('No old notifications to delete.');

            return self::SUCCESS;
        }

        $deleted = $query->delete();
        $this->info("Deleted {$deleted} old notification(s).");

        return self::SUCCESS;
    }
}
