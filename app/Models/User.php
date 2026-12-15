<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_BORROWER = 'borrower';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'last_activity_at',
        'profile_photo_path',
    ];

    protected $appends = ['avatar'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_activity_at' => 'datetime',
        ];
    }

    public function getAvatarAttribute(): ?string
    {
        $path = $this->profile_photo_path;

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isBorrower(): bool
    {
        return $this->role === self::ROLE_BORROWER;
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function bookCharges(): HasMany
    {
        return $this->hasMany(BookCharge::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function hasUnpaidBookCharges(): bool
    {
        if (! Schema::hasTable('book_charges')) {
            return false;
        }

        return DB::table('book_charges')
            ->where('user_id', $this->id)
            ->where('status', BookCharge::STATUS_UNPAID)
            ->exists();
    }

    public function hasAnyUnpaidCharges(): bool
    {
        return $this->hasUnpaidFines() || $this->hasUnpaidBookCharges();
    }

    /**
     * Integration point for the upcoming Fines module.
     * Blocks new borrowing requests when the borrower has unpaid fines.
     */
    public function hasUnpaidFines(): bool
    {
        if (! Schema::hasTable('fines')) {
            return false;
        }

        return DB::table('fines')
            ->where('user_id', $this->id)
            ->where('status', 'unpaid')
            ->exists();
    }
}
