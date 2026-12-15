<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MigrateBookCoversToStorageCommand extends Command
{
    protected $signature = 'app:migrate-book-covers-to-storage {--dry-run : Inspect without writing files or database changes}';

    protected $description = 'Copy legacy book cover blobs to the public disk without deleting the database copies';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $dryRun = (bool) $this->option('dry-run');
        $migrated = 0;
        $skipped = 0;
        $failed = 0;

        Book::query()
            ->whereNotNull('cover_image_data')
            ->orderBy('id')
            ->chunkById(1, function ($books) use ($disk, $dryRun, &$migrated, &$skipped, &$failed) {
                foreach ($books as $book) {
                    if ($book->cover_image && $disk->fileExists($book->cover_image)) {
                        $skipped++;
                        continue;
                    }

                    $contents = $book->cover_image_data;
                    $mime = $contents === null ? false : (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
                    $extension = $this->extensionForMime($mime);

                    if (! $extension) {
                        $this->warn("Book #{$book->id} has an unreadable or unsupported cover image.");
                        $failed++;
                        continue;
                    }

                    if ($dryRun) {
                        $migrated++;
                        continue;
                    }

                    $path = 'book-covers/'.$book->id.'-'.Str::uuid().'.'.$extension;

                    try {
                        if (! $disk->put($path, $contents)) {
                            throw new RuntimeException("Unable to write the cover file for book #{$book->id}.");
                        }

                        DB::transaction(function () use ($book, $path, $mime) {
                            if (! $book->forceFill([
                                'cover_image' => $path,
                                'cover_image_mime' => $mime,
                            ])->saveOrFail()) {
                                throw new RuntimeException("Unable to update the cover path for book #{$book->id}.");
                            }
                        });

                        $migrated++;
                    } catch (Throwable $exception) {
                        if ($disk->fileExists($path) && ! $disk->delete($path)) {
                            report(new RuntimeException("Unable to clean up failed cover migration file {$path}."));
                        }

                        report($exception);
                        $this->error("Failed to migrate the cover for book #{$book->id}.");
                        $failed++;
                    }
                }
            });

        $prefix = $dryRun ? 'Dry run complete' : 'Book cover migration complete';
        $this->info("{$prefix}: {$migrated} ".($dryRun ? 'would be migrated' : 'migrated').", {$skipped} already stored, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function extensionForMime(string|false|null $mime): ?string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
    }
}
