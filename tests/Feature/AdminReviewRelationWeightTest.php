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
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReviewRelationWeightTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_review_relation_weights_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.review-relation-weights.index'))
            ->assertOk()
            ->assertSee('Relation Weights');
    }

    public function test_non_admin_cannot_view_review_relation_weights_index(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('employee');

        $this->actingAs($user)
            ->get(route('admin.review-relation-weights.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_review_relation_weight(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.review-relation-weights.create')
            ->set('reviewer_relation', ReviewAssignment::RELATION_MANAGER)
            ->set('weight', '50')
            ->set('is_active', true)
            ->call('save')
            ->assertRedirect(route('admin.review-relation-weights.index'));

        $this->assertDatabaseHas('review_relation_weights', [
            'reviewer_relation' => ReviewAssignment::RELATION_MANAGER,
            'weight' => 50,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_review_relation_weight(): void
    {
        $this->actingAs($this->admin());
        $weight = ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_PEER,
            'weight' => 30,
            'is_active' => true,
        ]);

        Livewire::test('admin.review-relation-weights.edit', ['reviewRelationWeight' => $weight])
            ->set('weight', '35')
            ->set('is_active', false)
            ->call('save')
            ->assertRedirect(route('admin.review-relation-weights.index'));

        $this->assertDatabaseHas('review_relation_weights', [
            'id' => $weight->id,
            'weight' => 35,
            'is_active' => false,
        ]);
    }

    public function test_updating_relation_weight_recalculates_existing_review_summaries(): void
    {
        $this->actingAs($this->admin());

        ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_MANAGER,
            'weight' => 50,
            'is_active' => true,
        ]);
        $peerWeight = ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_PEER,
            'weight' => 50,
            'is_active' => true,
        ]);

        $period = ReviewPeriod::create([
            'name' => 'Q2 2026 Review',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);
        $reviewee = User::factory()->create();

        $this->response($period, $reviewee, ReviewAssignment::RELATION_MANAGER, 5);
        $this->response($period, $reviewee, ReviewAssignment::RELATION_PEER, 1);
        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'final_score' => 3.00,
        ]);

        Livewire::test('admin.review-relation-weights.edit', ['reviewRelationWeight' => $peerWeight])
            ->set('weight', '0')
            ->set('is_active', true)
            ->call('save')
            ->assertRedirect(route('admin.review-relation-weights.index'));

        $this->assertDatabaseHas('review_summaries', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'final_score' => 5.00,
        ]);
    }

    public function test_duplicate_relation_is_rejected(): void
    {
        $this->actingAs($this->admin());
        ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_MANAGER,
            'weight' => 50,
            'is_active' => true,
        ]);

        Livewire::test('admin.review-relation-weights.create')
            ->set('reviewer_relation', ReviewAssignment::RELATION_MANAGER)
            ->set('weight', '40')
            ->call('save')
            ->assertHasErrors(['reviewer_relation']);
    }

    public function test_weight_must_be_between_zero_and_one_hundred(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.review-relation-weights.create')
            ->set('reviewer_relation', ReviewAssignment::RELATION_SELF)
            ->set('weight', '-1')
            ->call('save')
            ->assertHasErrors(['weight']);

        Livewire::test('admin.review-relation-weights.create')
            ->set('reviewer_relation', ReviewAssignment::RELATION_SELF)
            ->set('weight', '101')
            ->call('save')
            ->assertHasErrors(['weight']);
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
}
