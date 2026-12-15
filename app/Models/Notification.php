<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public const TYPE_ADMIN_REGISTRATION = 'admin_registration';
    public const TYPE_ADMIN_BORROWING_REQUEST = 'admin_borrowing_request';
    public const TYPE_ADMIN_RETURN_REQUEST = 'admin_return_request';
    public const TYPE_SECURITY_PASSWORD_CHANGED = 'security_password_changed';
    public const TYPE_SECURITY_PASSWORD_RESET = 'security_password_reset';

    public const ADMIN_ACTIVITY_TYPES = [
        self::TYPE_ADMIN_REGISTRATION,
        self::TYPE_ADMIN_BORROWING_REQUEST,
        self::TYPE_ADMIN_RETURN_REQUEST,
    ];

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'unique_key',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
