<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->index('requested_at');
            $table->index(['status', 'requested_at']);
            $table->index(['status', 'due_date']);
            $table->index(['status', 'returned_at']);
        });

        Schema::table('book_charges', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index(['status', 'paid_at']);
        });

        Schema::table('book_charge_payments', function (Blueprint $table) {
            $table->index('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropIndex(['requested_at']);
            $table->dropIndex(['status', 'requested_at']);
            $table->dropIndex(['status', 'due_date']);
            $table->dropIndex(['status', 'returned_at']);
        });

        Schema::table('book_charges', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['status', 'paid_at']);
        });

        Schema::table('book_charge_payments', function (Blueprint $table) {
            $table->dropIndex(['paid_at']);
        });
    }
};
