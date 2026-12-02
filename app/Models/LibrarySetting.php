<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibrarySetting extends Model
{
    public const DEFAULT_MAX_ACTIVE_LOANS_PER_STUDENT = 3;
    public const DEFAULT_LOAN_DURATION_DAYS = 7;

    protected $fillable = [
        'max_active_loans_per_student',
        'default_loan_duration_days',
    ];

    protected function casts(): array
    {
        return [
            'max_active_loans_per_student' => 'integer',
            'default_loan_duration_days' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['max_active_loans_per_student' => self::DEFAULT_MAX_ACTIVE_LOANS_PER_STUDENT]
        );
    }
}
