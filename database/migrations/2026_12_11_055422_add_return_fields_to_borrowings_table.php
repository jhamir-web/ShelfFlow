<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->string('return_status')->default('none')->after('status')->index();
            $table->timestamp('return_requested_at')->nullable()->after('due_date');
            $table->timestamp('returned_at')->nullable()->after('return_requested_at');
            $table->foreignId('returned_by')->nullable()->after('approved_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropForeign(['returned_by']);
            $table->dropIndex(['return_status']);
            $table->dropColumn(['return_status', 'return_requested_at', 'returned_at', 'returned_by']);
        });
    }
};
