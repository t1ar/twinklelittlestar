<?php

namespace App\Console\Commands;

use App\Models\PostImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupOrphanImages extends Command
{
    protected $signature = 'images:cleanup {--dry-run : List orphan files without deleting them}';

    protected $description = 'Delete stored post image files that have no matching database record';

    public function handle(): int
    {
        $diskName = (string) config('images.disk', 'public');
        $directory = trim((string) config('images.directory', 'posts'), '/');
        $disk = Storage::disk($diskName);

        $allFiles = $disk->allFiles($directory);
        if ($allFiles === []) {
            $this->info('No stored post image files found.');

            return self::SUCCESS;
        }

        $knownPaths = PostImage::query()
            ->get(['path', 'thumb_path'])
            ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
            ->filter()
            ->flip();

        $orphans = array_values(array_filter(
            $allFiles,
            fn (string $file) => ! $knownPaths->has($file),
        ));

        if ($orphans === []) {
            $this->info('No orphan image files found.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            foreach ($orphans as $orphan) {
                $this->line("[dry-run] {$orphan}");
            }
            $this->info(count($orphans).' orphan file(s) would be deleted.');

            return self::SUCCESS;
        }

        $disk->delete($orphans);
        $this->info('Deleted '.count($orphans).' orphan image file(s).');

        return self::SUCCESS;
    }
}
