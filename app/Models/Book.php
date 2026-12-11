<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Book extends Model
{
    protected $fillable = [
        'title',
        'isbn',
        'author',
        'publisher',
        'publication_year',
        'category_id',
        'description',
        'cover_image',
        'cover_image_mime',
        'cover_image_data',
        'total_copies',
        'available_copies',
    ];

    protected $hidden = [
        'cover_image_data',
    ];

    protected $appends = [
        'cover_url',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover_image_mime) {
            return null;
        }

        return route('books.cover', [
            'book' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ], false);
    }

    /**
     * Determine whether any active borrowing records reference this book.
     */
    public function hasActiveBorrowings(): bool
    {
        if (! Schema::hasTable('borrowings')) {
            return false;
        }

        return DB::table('borrowings')
            ->where('book_id', $this->id)
            ->whereIn('status', ['pending', 'approved', 'borrowed', 'overdue', 'return_requested'])
            ->exists();
    }
}
