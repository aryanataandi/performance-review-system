<?php

namespace App\Services;

use App\Models\ReviewAssignment;
use App\Models\ReviewRelationWeight;
use App\Models\ReviewSummary;
use Illuminate\Support\Facades\DB;

class ReviewScoreCalculator
{
    public function recalculateSummary(int $periodId, int $revieweeId): ReviewSummary
    {
        $averages = $this->relationAverages($periodId, $revieweeId);
        $weights = $this->relationWeights();

        $selfScore = $averages[ReviewAssignment::RELATION_SELF] ?? null;
        $managerScore = $averages[ReviewAssignment::RELATION_MANAGER] ?? null;
        $peerScore = $averages[ReviewAssignment::RELATION_PEER] ?? null;
        $subordinateScore = $averages[ReviewAssignment::RELATION_SUBORDINATE] ?? null;
        $finalScore = $this->weightedFinalScore($averages, $weights);

        return ReviewSummary::updateOrCreate(
            [
                'review_period_id' => $periodId,
                'reviewee_id' => $revieweeId,
            ],
            [
                'self_score' => $selfScore,
                'manager_score' => $managerScore,
                'peer_score' => $peerScore,
                'subordinate_score' => $subordinateScore,
                'final_score' => $finalScore,
                'weight_breakdown' => [
                    'relation_weights' => $weights,
                    'scores' => $averages,
                    'formula' => 'question_weighted_relation_average_then_relation_weighted_final_score',
                ],
                'status' => 'calculated',
            ],
        );
    }

    public function relationAverages(int $periodId, int $revieweeId): array
    {
        return DB::table('review_assignments')
            ->join('review_responses', 'review_assignments.id', '=', 'review_responses.review_assignment_id')
            ->join('questions', 'review_responses.question_id', '=', 'questions.id')
            ->where('review_assignments.review_period_id', $periodId)
            ->where('review_assignments.reviewee_id', $revieweeId)
            ->where('review_assignments.status', ReviewAssignment::STATUS_COMPLETED)
            ->whereNotNull('review_responses.score')
            ->where('questions.weight', '>', 0)
            ->select(
                'review_assignments.relation',
                DB::raw('SUM(review_responses.score * questions.weight) / SUM(questions.weight) as avg_score'),
            )
            ->groupBy('review_assignments.relation')
            ->pluck('avg_score', 'relation')
            ->map(fn ($score) => round((float) $score, 2))
            ->all();
    }

    public function relationWeights(): array
    {
        return ReviewRelationWeight::query()
            ->where('is_active', true)
            ->pluck('weight', 'reviewer_relation')
            ->map(fn ($weight) => (float) $weight)
            ->all();
    }

    public function weightedFinalScore(array $relationScores, array $relationWeights): ?float
    {
        $weightedTotal = 0;
        $activeWeightTotal = 0;

        foreach ($relationScores as $relation => $score) {
            if ($score === null) {
                continue;
            }

            $weight = (float) ($relationWeights[$relation] ?? 0);

            if ($weight <= 0) {
                continue;
            }

            $weightedTotal += ((float) $score) * $weight;
            $activeWeightTotal += $weight;
        }

        if ($activeWeightTotal <= 0) {
            return null;
        }

        return round($weightedTotal / $activeWeightTotal, 2);
    }
}
