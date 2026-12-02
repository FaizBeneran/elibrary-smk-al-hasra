<?php

namespace App\Services;

use App\Models\LibrarySetting;
use App\Models\Peminjaman;
use App\Models\User;

class LibraryLoanPolicy
{
    public const ACTIVE_STATUSES = ['pending', 'dipinjam'];

    public function activeLoanCount(User $siswa): int
    {
        return Peminjaman::query()
            ->where('user_id', $siswa->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->count();
    }

    public function hasActiveLoanForBook(User $siswa, int $bukuId): bool
    {
        return Peminjaman::query()
            ->where('user_id', $siswa->id)
            ->where('buku_id', $bukuId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->exists();
    }

    public function maxActiveLoans(): int
    {
        return (int) (LibrarySetting::query()
            ->whereKey(1)
            ->value('max_active_loans_per_student')
            ?? LibrarySetting::DEFAULT_MAX_ACTIVE_LOANS_PER_STUDENT);
    }

    public function defaultLoanDurationDays(): int
    {
        return (int) (LibrarySetting::query()
            ->whereKey(1)
            ->value('default_loan_duration_days')
            ?? LibrarySetting::DEFAULT_LOAN_DURATION_DAYS);
    }
}
