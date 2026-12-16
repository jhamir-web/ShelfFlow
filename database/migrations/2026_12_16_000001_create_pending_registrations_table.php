<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('profile_photo_path')->nullable();
            $table->string('otp_hash');
            $table->timestamp('otp_expires_at')->index();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('last_otp_sent_at');
            $table->unsignedTinyInteger('resend_count')->default(0);
            $table->timestamp('resend_window_started_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');
    }
};
