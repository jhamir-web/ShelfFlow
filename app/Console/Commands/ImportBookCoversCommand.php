<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportBookCoversCommand extends Command
{
    protected $signature = 'app:import-book-covers';

    protected $description = 'Refresh MIME metadata for book covers already stored on the public disk';

    public function handle(): int
    {
        $imported = 0;
        $skipped = 0;
        $failed = 0;

        $books = Book::query()
            ->whereNotNull('cover_image')
            ->get(['id', 'title', 'cover_image', 'cover_image_mime']);

        $disk = Storage::disk('public');

        foreach ($books as $book) {
            if (! $disk->fileExists($book->cover_image)) {
                $this->warn("Missing cover file for book #{$book->id} ({$book->title}).");
                $failed++;
                continue;
            }

            $mime = $disk->mimeType($book->cover_image);

            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $this->warn("Unsupported cover image for book #{$book->id} ({$book->title}).");
                $failed++;
                continue;
            }

            if ($book->cover_image_mime === $mime) {
                $skipped++;
                continue;
            }

            if (! $book->forceFill(['cover_image_mime' => $mime])->saveOrFail()) {
                $this->error("Failed to refresh the cover metadata for book #{$book->id}.");
                $failed++;
                continue;
            }

            $imported++;
        }

        $this->info("Book cover metadata refresh complete: {$imported} updated, {$skipped} unchanged, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
