<?php

namespace App\Services;

use App\Models\ReviewAssignment;

class ReviewSummaryRecalculator
{
    public function __construct(
        private readonly ReviewScoreCalculator $calculator,
    ) {}

    public function recalculateAll(?int $periodId = null, ?int $revieweeId = null): int
    {
        $count = 0;

        ReviewAssignment::query()
            ->select(['review_period_id', 'reviewee_id'])
            ->when($periodId, fn ($query) => $query->where('review_period_id', $periodId))
            ->when($revieweeId, fn ($query) => $query->where('reviewee_id', $revieweeId))
            ->distinct()
            ->orderBy('review_period_id')
            ->orderBy('reviewee_id')
            ->chunk(100, function ($assignments) use (&$count) {
                foreach ($assignments as $assignment) {
                    $this->calculator->recalculateSummary($assignment->review_period_id, $assignment->reviewee_id);
                    $count++;
                }
            });

        return $count;
    }
}
