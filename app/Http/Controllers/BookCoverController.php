<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BookCoverController extends Controller
{
    public function __invoke(int $bookId): Response
    {
        $book = Book::query()
            ->select(['id', 'cover_image', 'cover_image_mime', 'cover_image_data'])
            ->findOrFail($bookId);

        if (! $book->cover_image_mime) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if ($book->cover_image && $disk->fileExists($book->cover_image)) {
            return $disk->response($book->cover_image, null, [
                'Content-Type' => $book->cover_image_mime,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        if (! $book->cover_image_data) {
            abort(404);
        }

        return response($book->cover_image_data, 200, [
            'Content-Type' => $book->cover_image_mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
