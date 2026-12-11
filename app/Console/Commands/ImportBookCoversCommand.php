<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportBookCoversCommand extends Command
{
    protected $signature = 'app:import-book-covers';

    protected $description = 'Import existing book cover files from public storage into MariaDB LONGBLOB';

    public function handle(): int
    {
        $imported = 0;
        $skipped = 0;
        $failed = 0;

        $books = Book::query()
            ->whereNotNull('cover_image')
            ->get(['id', 'title', 'cover_image', 'cover_image_mime', 'cover_image_data']);

        foreach ($books as $book) {
            if ($book->cover_image_data !== null && $book->cover_image_mime !== null) {
                $skipped++;
                continue;
            }

            $disk = Storage::disk('public');

            if (! $disk->exists($book->cover_image)) {
                $this->warn("Missing file for book #{$book->id} ({$book->title}): {$book->cover_image}");
                $failed++;
                continue;
            }

            $path = $disk->path($book->cover_image);
            $bytes = @file_get_contents($path);
            $mime = @mime_content_type($path);

            if ($bytes === false || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $this->warn("Invalid or unreadable image for book #{$book->id} ({$book->title}).");
                $failed++;
                continue;
            }

            $book->update([
                'cover_image_data' => $bytes,
                'cover_image_mime' => $mime,
            ]);

            $imported++;
        }

        $this->info("Book cover import complete: {$imported} imported, {$skipped} skipped, {$failed} failed.");

        return self::SUCCESS;
    }
}
