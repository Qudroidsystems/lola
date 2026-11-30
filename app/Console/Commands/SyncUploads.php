<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Copies images saved in the old location (storage/app/public) into
 * public/storage, where the website serves them. Safe to run more than once —
 * existing files are never overwritten.
 */
class SyncUploads extends Command
{
    protected $signature = 'lola:sync-uploads';

    protected $description = 'Copy uploaded images from storage/app/public into public/storage and check the folder is writable';

    public function handle(): int
    {
        $from = storage_path('app/public');
        $to = config('filesystems.disks.public.root');

        if (is_link($to)) {
            $this->info("$to is a link to " . readlink($to) . ' — uploads already land in the right place.');
        }

        File::ensureDirectoryExists($to);
        foreach (['uploads', 'avatars'] as $dir) {
            File::ensureDirectoryExists($to . '/' . $dir);
        }

        $copied = 0;
        if (is_dir($from) && realpath($from) !== realpath($to)) {
            foreach (File::allFiles($from) as $file) {
                $rel = $file->getRelativePathname();
                if (str_starts_with(basename($rel), '.')) {
                    continue;
                }
                $target = $to . '/' . $rel;
                if (!file_exists($target)) {
                    File::ensureDirectoryExists(dirname($target));
                    File::copy($file->getPathname(), $target);
                    $copied++;
                }
            }
        }
        $this->info("Copied $copied image(s) into $to.");

        $probe = $to . '/uploads/.write-test';
        if (@file_put_contents($probe, 'ok') === false) {
            $this->error("$to/uploads is NOT writable by PHP. Fix the folder permissions (e.g. chmod -R 775) or uploads will fail.");
            return self::FAILURE;
        }
        @unlink($probe);
        $this->info('Upload folder is writable.');

        $this->line('PHP upload limit: ' . ini_get('upload_max_filesize') . ' per file, ' . ini_get('post_max_size') . ' per form. GD: ' . (extension_loaded('gd') ? 'yes' : 'NO (photos won\'t be resized)'));

        return self::SUCCESS;
    }
}
