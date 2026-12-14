<?php

namespace App\Console\Commands;

use App\Models\Community;
use Illuminate\Console\Command;

class PurgeDeletedCommunities extends Command
{
    protected $signature = 'communities:purge-deleted
                            {--days=30 : Grace period in days before permanent purge}
                            {--dry-run : List communities eligible for purge without deleting them}';

    protected $description = 'Permanently purge soft-deleted communities whose recovery grace period has expired';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days);

        $communities = Community::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->orderBy('id')
            ->get();

        if ($communities->isEmpty()) {
            $this->info('No expired soft-deleted communities to purge.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($communities as $community) {
                $this->line("[dry-run] t/{$community->name} (deleted {$community->deleted_at?->toDateTimeString()})");
            }
            $this->info($communities->count().' community(ies) would be permanently purged.');

            return self::SUCCESS;
        }

        $purgedCount = 0;
        foreach ($communities as $community) {
            $community->forceDelete();
            $purgedCount++;
        }

        $this->info("Permanently purged {$purgedCount} expired community(ies).");

        return self::SUCCESS;
    }
}
