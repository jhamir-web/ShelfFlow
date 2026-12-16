<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Facades\Storage;

class PendingRegistration extends Model
{
    use Prunable;

    protected $hidden = [
        'password',
        'otp_hash',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'profile_photo_path',
        'otp_hash',
        'otp_expires_at',
        'otp_attempts',
        'last_otp_sent_at',
        'resend_count',
        'resend_window_started_at',
    ];

    protected function casts(): array
    {
        return [
            'otp_expires_at' => 'datetime',
            'last_otp_sent_at' => 'datetime',
            'resend_window_started_at' => 'datetime',
            'otp_attempts' => 'integer',
            'resend_count' => 'integer',
        ];
    }

    public function prunable(): \Illuminate\Database\Eloquent\Builder
    {
        return static::query()->where('otp_expires_at', '<=', now());
    }

    protected static function booted(): void
    {
        static::deleting(function (self $pendingRegistration) {
            if ($pendingRegistration->profile_photo_path) {
                Storage::disk('public')->delete($pendingRegistration->profile_photo_path);
            }
        });
    }
}
