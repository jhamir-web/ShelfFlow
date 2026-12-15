<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Category extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
    ];

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            $category->name = trim($category->name);
            $category->normalized_name = mb_strtolower($category->name);
        });
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * Determine whether any books are assigned to this category.
     */
    public function hasBooks(): bool
    {
        if (! Schema::hasTable('books')) {
            return false;
        }

        return DB::table('books')->where('category_id', $this->id)->exists();
    }
}
