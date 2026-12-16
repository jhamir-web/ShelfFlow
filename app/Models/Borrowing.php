<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Borrowing extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_RETURNED = 'returned';

    public const RETURN_NONE = 'none';

    public const RETURN_REQUESTED = 'requested';

    public const RETURN_CONFIRMED = 'confirmed';

    public const CONDITION_GOOD = 'good';

    public const CONDITION_DAMAGED = 'damaged';

    public const CONDITION_LOST = 'lost';

    protected $fillable = [
        'user_id',
        'borrower_name',
        'borrower_email',
        'book_id',
        'approved_by',
        'rejected_by',
        'returned_by',
        'status',
        'return_status',
        'condition',
        'inspection_notes',
        'rejection_reason',
        'requested_at',
        'rejected_at',
        'borrowed_at',
        'due_date',
        'return_requested_at',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'rejected_at' => 'datetime',
            'borrowed_at' => 'datetime',
            'due_date' => 'datetime',
            'return_requested_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(Fine::class);
    }

    public function bookCharge(): HasOne
    {
        return $this->hasOne(BookCharge::class);
    }

    public function inspectionImages(): HasMany
    {
        return $this->hasMany(BorrowingInspectionImage::class);
    }
}
