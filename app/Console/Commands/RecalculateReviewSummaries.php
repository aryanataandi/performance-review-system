<?php

namespace App\Console\Commands;

use App\Services\ReviewSummaryRecalculator;
use Illuminate\Console\Command;

class RecalculateReviewSummaries extends Command
{
    protected $signature = 'reviews:recalculate-summaries {--period_id=} {--reviewee_id=}';

    protected $description = 'Recalculate review summaries using current relation weights and question weights.';

    public function handle(ReviewSummaryRecalculator $recalculator): int
    {
        $count = $recalculator->recalculateAll(
            $this->option('period_id') ? (int) $this->option('period_id') : null,
            $this->option('reviewee_id') ? (int) $this->option('reviewee_id') : null,
        );

        $this->info("Recalculated {$count} review summaries.");

        return self::SUCCESS;
    }
}
