<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('cover_image_mime', 50)->nullable()->after('cover_image');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE books ADD cover_image_data LONGBLOB NULL AFTER cover_image_mime');
        } else {
            Schema::table('books', function (Blueprint $table) {
                $table->binary('cover_image_data')->nullable()->after('cover_image_mime');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['cover_image_data', 'cover_image_mime']);
        });
    }
};
