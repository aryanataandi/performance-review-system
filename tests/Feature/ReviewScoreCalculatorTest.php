<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Question;
use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\ReviewRelationWeight;
use App\Models\ReviewResponse;
use App\Models\User;
use App\Services\ReviewScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ReviewScoreCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_weighted_final_score_uses_relation_weights(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_MANAGER, 50);
        $this->weight(ReviewAssignment::RELATION_PEER, 30);
        $this->weight(ReviewAssignment::RELATION_SELF, 20);

        $this->response($period, $reviewee, ReviewAssignment::RELATION_MANAGER, 5);
        $this->response($period, $reviewee, ReviewAssignment::RELATION_PEER, 3);
        $this->response($period, $reviewee, ReviewAssignment::RELATION_SELF, 4);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'manager_score' => 5.00,
            'peer_score' => 3.00,
            'self_score' => 4.00,
            'final_score' => 4.20,
        ]);
    }

    public function test_relation_average_uses_question_weights_before_relation_weights(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_MANAGER, 50);
        $this->weight(ReviewAssignment::RELATION_PEER, 50);

        $this->weightedResponse($period, $reviewee, ReviewAssignment::RELATION_MANAGER, [
            ['score' => 5, 'weight' => 3],
            ['score' => 1, 'weight' => 1],
        ]);
        $this->weightedResponse($period, $reviewee, ReviewAssignment::RELATION_PEER, [
            ['score' => 2, 'weight' => 1],
        ]);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'manager_score' => 4.00,
            'peer_score' => 2.00,
            'final_score' => 3.00,
        ]);
    }

    public function test_recalculate_weighted_scores_command_recalculates_existing_data(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_MANAGER, 100);

        $question = $this->weightedResponse($period, $reviewee, ReviewAssignment::RELATION_MANAGER, [
            ['score' => 5, 'weight' => 1],
            ['score' => 1, 'weight' => 1],
        ])->first();

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'final_score' => 3.00,
        ]);

        $question->update(['weight' => 3]);

        $this->artisan('reviews:recalculate-weighted-scores', [
            '--period_id' => $period->id,
            '--reviewee_id' => $reviewee->id,
        ])
            ->expectsOutput('Recalculated 1 weighted review summaries.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'final_score' => 4.00,
        ]);
    }

    public function test_missing_relation_score_excludes_that_weight_from_denominator(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_MANAGER, 50);
        $this->weight(ReviewAssignment::RELATION_PEER, 30);
        $this->weight(ReviewAssignment::RELATION_SELF, 20);

        $this->response($period, $reviewee, ReviewAssignment::RELATION_MANAGER, 5);
        $this->response($period, $reviewee, ReviewAssignment::RELATION_PEER, 3);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'final_score' => 4.25,
        ]);
    }

    public function test_zero_weight_relation_is_ignored_in_final_score(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_MANAGER, 50);
        $this->weight(ReviewAssignment::RELATION_SUBORDINATE, 0);

        $this->response($period, $reviewee, ReviewAssignment::RELATION_MANAGER, 5);
        $this->response($period, $reviewee, ReviewAssignment::RELATION_SUBORDINATE, 1);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'manager_score' => 5.00,
            'subordinate_score' => 1.00,
            'final_score' => 5.00,
        ]);
    }

    public function test_no_active_weight_returns_null_final_score(): void
    {
        $period = $this->period();
        $reviewee = User::factory()->create();
        $this->weight(ReviewAssignment::RELATION_PEER, 0);

        $this->response($period, $reviewee, ReviewAssignment::RELATION_PEER, 4);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'peer_score' => 4.00,
            'final_score' => null,
        ]);
    }

    private function period(): ReviewPeriod
    {
        return ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_ACTIVE,
        ]);
    }

    private function weight(string $relation, float $weight): void
    {
        ReviewRelationWeight::create([
            'reviewer_relation' => $relation,
            'weight' => $weight,
            'is_active' => true,
        ]);
    }

    private function response(ReviewPeriod $period, User $reviewee, string $relation, float $score): void
    {
        $competency = Competency::firstOrCreate(['name' => 'Ownership']);
        $question = Question::firstOrCreate(
            ['question' => 'Takes ownership.'],
            [
                'competency_id' => $competency->id,
                'type' => Question::TYPE_RATING,
                'weight' => 1,
                'is_active' => true,
            ],
        );
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => User::factory()->create()->id,
            'reviewee_id' => $reviewee->id,
            'relation' => $relation,
            'status' => ReviewAssignment::STATUS_COMPLETED,
        ]);

        ReviewResponse::create([
            'review_assignment_id' => $assignment->id,
            'question_id' => $question->id,
            'score' => $score,
        ]);
    }

    private function weightedResponse(ReviewPeriod $period, User $reviewee, string $relation, array $responses): Collection
    {
        $competency = Competency::firstOrCreate(['name' => 'Ownership']);
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => User::factory()->create()->id,
            'reviewee_id' => $reviewee->id,
            'relation' => $relation,
            'status' => ReviewAssignment::STATUS_COMPLETED,
        ]);

        return collect($responses)->map(function (array $response, int $index) use ($assignment, $competency) {
            $question = Question::create([
                'competency_id' => $competency->id,
                'question' => 'Weighted question '.$assignment->id.'-'.$index,
                'type' => Question::TYPE_RATING,
                'weight' => $response['weight'],
                'is_active' => true,
            ]);

            ReviewResponse::create([
                'review_assignment_id' => $assignment->id,
                'question_id' => $question->id,
                'score' => $response['score'],
            ]);

            return $question;
        });
    }
}
