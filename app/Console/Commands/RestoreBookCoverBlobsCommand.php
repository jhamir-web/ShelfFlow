<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RestoreBookCoverBlobsCommand extends Command
{
    protected $signature = 'app:restore-book-cover-blobs {--dry-run : Inspect without writing to the database}';

    protected $description = 'Restore missing book cover blobs from public storage for application rollback';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $dryRun = (bool) $this->option('dry-run');
        $restored = 0;
        $failed = 0;

        if (! $dryRun && DB::connection()->getDriverName() === 'mysql') {
            $packetLimit = (int) DB::scalar('SELECT @@max_allowed_packet');

            if ($packetLimit < 16 * 1024 * 1024) {
                $this->error('Set MySQL max_allowed_packet to at least 16M and restart MySQL before restoring cover blobs.');

                return self::FAILURE;
            }
        }

        Book::query()
            ->whereNotNull('cover_image')
            ->whereNull('cover_image_data')
            ->orderBy('id')
            ->chunkById(1, function ($books) use ($disk, $dryRun, &$restored, &$failed) {
                foreach ($books as $book) {
                    try {
                        if (! $disk->fileExists($book->cover_image)) {
                            $this->warn("Missing cover file for book #{$book->id}.");
                            $failed++;
                            continue;
                        }

                        $contents = $disk->get($book->cover_image);
                        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

                        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                            $this->warn("Book #{$book->id} has an unsupported cover image.");
                            $failed++;
                            continue;
                        }

                        if ($dryRun) {
                            $restored++;
                            continue;
                        }

                        DB::transaction(function () use ($book, $contents, $mime) {
                            if (! $book->forceFill([
                                'cover_image_data' => $contents,
                                'cover_image_mime' => $mime,
                            ])->saveOrFail()) {
                                throw new \RuntimeException("Unable to restore the cover blob for book #{$book->id}.");
                            }
                        });

                        $restored++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $this->error("Failed to restore the cover for book #{$book->id}.");
                        $failed++;
                    }
                }
            });

        $prefix = $dryRun ? 'Dry run complete' : 'Book cover rollback preparation complete';
        $this->info("{$prefix}: {$restored} ".($dryRun ? 'would be restored' : 'restored').", {$failed} failed.");

        if ($failed > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
