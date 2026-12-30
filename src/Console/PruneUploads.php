<?php

namespace InternetGuru\LaravelFeedback\Console;

use Illuminate\Console\Command;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

/**
 * Livewire deletes old uploads only when a later one finishes, so on a quiet
 * site an abandoned upload would stay for good.
 */
class PruneUploads extends Command
{
    protected $signature = 'ig-feedback:prune-uploads';

    protected $description = 'Delete temporary uploads older than 24 hours';

    public function handle(): int
    {
        if (FileUploadConfiguration::isUsingS3() || ! FileUploadConfiguration::shouldCleanupOldUploads()) {
            return self::SUCCESS;
        }

        $storage = FileUploadConfiguration::storage();
        $limit = now()->subDay()->getTimestamp();
        $deleted = 0;

        foreach ($storage->allFiles(FileUploadConfiguration::path()) as $path) {
            if ($storage->exists($path) && $storage->lastModified($path) < $limit && $storage->delete($path)) {
                $deleted++;
            }
        }

        $this->info("Deleted {$deleted} temporary files.");

        return self::SUCCESS;
    }
}
