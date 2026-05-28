<?php

namespace App\Console\Commands;

use App\Models\ReviewAssignment;
use App\Services\ReviewScoreCalculator;
use Illuminate\Console\Command;

class RecalculateReviewSummaries extends Command
{
    protected $signature = 'reviews:recalculate-summaries {--period_id=} {--reviewee_id=}';

    protected $description = 'Recalculate review summaries using current relation weights.';

    public function handle(ReviewScoreCalculator $calculator): int
    {
        $count = 0;

        ReviewAssignment::query()
            ->select(['review_period_id', 'reviewee_id'])
            ->when($this->option('period_id'), fn ($query, $periodId) => $query->where('review_period_id', $periodId))
            ->when($this->option('reviewee_id'), fn ($query, $revieweeId) => $query->where('reviewee_id', $revieweeId))
            ->distinct()
            ->orderBy('review_period_id')
            ->orderBy('reviewee_id')
            ->chunk(100, function ($assignments) use ($calculator, &$count) {
                foreach ($assignments as $assignment) {
                    $calculator->recalculateSummary($assignment->review_period_id, $assignment->reviewee_id);
                    $count++;
                }
            });

        $this->info("Recalculated {$count} review summaries.");

        return self::SUCCESS;
    }
}
