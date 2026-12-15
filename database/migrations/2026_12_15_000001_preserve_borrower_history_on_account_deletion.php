<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->string('borrower_name')->nullable()->after('user_id');
            $table->string('borrower_email')->nullable()->after('borrower_name');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('book_charges', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        DB::table('borrowings')
            ->whereNotNull('user_id')
            ->whereNull('borrower_name')
            ->update([
                'borrower_name' => DB::raw('(SELECT name FROM users WHERE users.id = borrowings.user_id)'),
                'borrower_email' => DB::raw('(SELECT email FROM users WHERE users.id = borrowings.user_id)'),
            ]);
    }

    public function down(): void
    {
        if (DB::table('borrowings')->whereNull('user_id')->exists()
            || DB::table('fines')->whereNull('user_id')->exists()
            || DB::table('book_charges')->whereNull('user_id')->exists()) {
            throw new \RuntimeException('Cannot roll back borrower history preservation after account records have been detached.');
        }

        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['borrower_name', 'borrower_email']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('book_charges', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
