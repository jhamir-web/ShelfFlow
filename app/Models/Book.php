<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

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
        'archived_at',
    ];

    protected $hidden = [
        'cover_image_data',
    ];

    protected $appends = [
        'cover_url',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
        ];
    }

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

        if ($this->cover_image && Storage::disk('public')->fileExists($this->cover_image)) {
            return Storage::disk('public')->url($this->cover_image);
        }

        return route('books.cover', [
            'book' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ], false);
    }

    public function hasBorrowingHistory(): bool
    {
        return $this->borrowings()->exists();
    }
}
