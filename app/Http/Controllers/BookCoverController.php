<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Response;

class BookCoverController extends Controller
{
    public function __invoke(int $bookId): Response
    {
        $book = Book::query()
            ->select(['id', 'cover_image_mime', 'cover_image_data'])
            ->findOrFail($bookId);

        if (! $book->cover_image_data || ! $book->cover_image_mime) {
            abort(404);
        }

        return response($book->cover_image_data, 200, [
            'Content-Type' => $book->cover_image_mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
