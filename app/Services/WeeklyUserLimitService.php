<?php

namespace App\Services;

use App\Models\BataReport;
use App\Models\Cendol;
use App\Models\User;
use App\Models\UserWeeklyLimit;
use Carbon\CarbonImmutable;

class WeeklyUserLimitService
{
    public function weekStartDate(): string
    {
        return CarbonImmutable::now()->startOfWeek()->toDateString();
    }

    public function cendolLimit(User $user): int
    {
        return $user->weeklyLimit?->is_active
            ? $user->weeklyLimit->cendol_limit_per_week
            : UserWeeklyLimit::DEFAULT_CENDOL_LIMIT;
    }

    public function bataLimit(User $user): int
    {
        return $user->weeklyLimit?->is_active
            ? $user->weeklyLimit->bata_limit_per_week
            : UserWeeklyLimit::DEFAULT_BATA_LIMIT;
    }

    public function cendolUsed(User $user): int
    {
        return Cendol::query()
            ->where('giver_id', $user->id)
            ->where('week_start_date', $this->weekStartDate())
            ->count();
    }

    public function bataUsed(User $user): int
    {
        return BataReport::query()
            ->where('reporter_id', $user->id)
            ->where('week_start_date', $this->weekStartDate())
            ->count();
    }

    public function canGiveCendol(User $user): bool
    {
        return $this->cendolUsed($user) < $this->cendolLimit($user);
    }

    public function canGiveBata(User $user): bool
    {
        return $this->bataUsed($user) < $this->bataLimit($user);
    }
}
