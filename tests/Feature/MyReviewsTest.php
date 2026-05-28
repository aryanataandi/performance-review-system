<?php

namespace Tests\Feature;

use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\User;
use App\Models\Competency;
use App\Models\Question;
use App\Models\ReviewResponse;
use App\Models\ReviewSummary;
use Database\Seeders\ReviewRelationWeightSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyReviewsTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function reviewPeriod(): ReviewPeriod
    {
        return ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_ACTIVE,
        ]);
    }

    public function test_user_can_view_my_reviews_index(): void
    {
        $user = $this->user();
        $this->actingAs($user)
            ->get(route('my-reviews.index'))
            ->assertOk()
            ->assertSee('My Review Assignments');
    }

    public function test_user_only_sees_active_and_completed_assignments(): void
    {
        $user = $this->user();
        $colleague1 = User::factory()->create(['name' => 'Colleague One']);
        $colleague2 = User::factory()->create(['name' => 'Colleague Two']);
        $colleague3 = User::factory()->create(['name' => 'Colleague Three']);
        
        $period = $this->reviewPeriod();

        // Active (should see)
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $user->id,
            'reviewee_id' => $colleague1->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_ACTIVE,
        ]);

        // Draft (should not see)
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $user->id,
            'reviewee_id' => $colleague2->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        // Cancelled (should not see)
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $user->id,
            'reviewee_id' => $colleague3->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_CANCELLED,
        ]);

        Livewire::actingAs($user)
            ->test('my-reviews.index')
            ->assertSee('Colleague One')
            ->assertDontSee('Colleague Two')
            ->assertDontSee('Colleague Three');
    }

    public function test_user_can_submit_assessment_form_and_calculations_occur(): void
    {
        $this->seed(ReviewRelationWeightSeeder::class);

        $reviewer = $this->user();
        $reviewee = User::factory()->create(['name' => 'John Doe']);
        $period = $this->reviewPeriod();

        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_ACTIVE,
        ]);

        // Setup competencies and questions
        $competency = Competency::create(['name' => 'Leadership']);
        $q1 = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Is this person a good leader?',
            'type' => Question::TYPE_RATING,
            'is_active' => true,
        ]);
        $q2 = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Are they team-oriented?',
            'type' => Question::TYPE_YES_NO,
            'is_active' => true,
        ]);
        $q3 = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Explain their performance.',
            'type' => Question::TYPE_TEXT,
            'is_active' => true,
        ]);

        Livewire::actingAs($reviewer)
            ->test('my-reviews.assess', ['assignment' => $assignment])
            ->set('scores.' . $q1->id, 4)
            ->set('scores.' . $q2->id, 5) // Yes
            ->set('comments.' . $q3->id, 'Excellent work all around!')
            ->call('save')
            ->assertRedirect(route('my-reviews.index'));

        // Check if database updated correctly
        $this->assertDatabaseHas('review_assignments', [
            'id' => $assignment->id,
            'status' => ReviewAssignment::STATUS_COMPLETED,
        ]);

        $this->assertDatabaseHas('review_responses', [
            'review_assignment_id' => $assignment->id,
            'question_id' => $q1->id,
            'score' => 4.00,
        ]);

        $this->assertDatabaseHas('review_responses', [
            'review_assignment_id' => $assignment->id,
            'question_id' => $q2->id,
            'score' => 5.00,
        ]);

        $this->assertDatabaseHas('review_responses', [
            'review_assignment_id' => $assignment->id,
            'question_id' => $q3->id,
            'score' => null,
            'comment' => 'Excellent work all around!',
        ]);

        // Check if review summary calculations occurred correctly
        // John Doe is assessed as PEER (scores: 4 and 5 -> average is 4.5)
        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'peer_score' => 4.50,
            'final_score' => 4.50,
        ]);
    }
}
