<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibrarySetting extends Model
{
    public const DEFAULT_BORROWING_PERIOD_DAYS = 3;

    public const DEFAULT_MAX_ACTIVE_BORROWINGS = 3;

    public const DEFAULT_FINE_RATE_PER_WORKING_DAY = 5;

    protected $fillable = [
        'borrowing_period_days',
        'max_active_borrowings',
        'fine_rate_per_working_day',
    ];

    protected function casts(): array
    {
        return [
            'borrowing_period_days' => 'integer',
            'max_active_borrowings' => 'integer',
            'fine_rate_per_working_day' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'borrowing_period_days' => self::DEFAULT_BORROWING_PERIOD_DAYS,
                'max_active_borrowings' => self::DEFAULT_MAX_ACTIVE_BORROWINGS,
                'fine_rate_per_working_day' => self::DEFAULT_FINE_RATE_PER_WORKING_DAY,
            ],
        );
    }
}
