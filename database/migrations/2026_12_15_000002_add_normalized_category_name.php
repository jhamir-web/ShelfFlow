<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $normalizedNames = [];

        foreach (DB::table('categories')->orderBy('id')->get(['id', 'name']) as $category) {
            $normalized = mb_strtolower(trim((string) $category->name));

            if (isset($normalizedNames[$normalized])) {
                throw new \RuntimeException(
                    "Cannot add normalized category uniqueness: categories {$normalizedNames[$normalized]} and {$category->id} share the same case-insensitive name. Rename duplicates without deleting categories."
                );
            }

            $normalizedNames[$normalized] = $category->id;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->string('normalized_name')->nullable();
        });

        foreach (DB::table('categories')->orderBy('id')->get(['id', 'name']) as $category) {
            DB::table('categories')
                ->where('id', $category->id)
                ->update(['normalized_name' => mb_strtolower(trim((string) $category->name))]);
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('normalized_name');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['normalized_name']);
            $table->dropColumn('normalized_name');
        });
    }
};
