<?php

namespace Tests\Feature;

use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReviewAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function reviewPeriod(): ReviewPeriod
    {
        return ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);
    }

    public function test_admin_can_view_review_assignments_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.review-assignments.index'))
            ->assertOk()
            ->assertSee('Review Assignments');
    }

    public function test_non_admin_cannot_view_review_assignments_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.review-assignments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_review_assignment(): void
    {
        $this->actingAs($admin = $this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create(['name' => 'Reviewer User']);
        $reviewee = User::factory()->create(['name' => 'Reviewee User']);

        Livewire::test('admin.review-assignments.create')
            ->set('review_period_id', (string) $period->id)
            ->set('reviewee_id', (string) $reviewee->id)
            ->set('status', ReviewAssignment::STATUS_DRAFT)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $reviewer->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => 'Initial peer assignment']
            ])
            ->call('save')
            ->assertRedirect(route('admin.review-assignments.index'));

        $this->assertDatabaseHas('review_assignments', [
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
            'assigned_by' => $admin->id,
        ]);
    }

    public function test_admin_can_update_review_assignment_batch(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $newPeriod = ReviewPeriod::create([
            'name' => 'Q2 2026 Review',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);
        $reviewer = User::factory()->create(['name' => 'Reviewer User']);
        $reviewee = User::factory()->create(['name' => 'Reviewee User']);
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.edit', ['reviewAssignment' => $assignment])
            ->set('review_period_id', (string) $newPeriod->id)
            ->set('reviewee_id', (string) $reviewee->id)
            ->set('status', ReviewAssignment::STATUS_ACTIVE)
            ->set('reviewers', [
                [
                    'id' => 'row1',
                    'assignment_id' => $assignment->id,
                    'user_id' => (string) $reviewer->id,
                    'relation' => ReviewAssignment::RELATION_MANAGER,
                    'notes' => 'Updated assignment',
                ],
            ])
            ->call('save')
            ->assertRedirect(route('admin.review-assignments.index'));

        $this->assertDatabaseHas('review_assignments', [
            'id' => $assignment->id,
            'review_period_id' => $newPeriod->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_ACTIVE,
            'notes' => 'Updated assignment',
        ]);
    }

    public function test_admin_can_soft_delete_review_assignment(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create();
        $reviewee = User::factory()->create();
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->call('delete', $assignment->id);

        $this->assertSoftDeleted('review_assignments', ['id' => $assignment->id]);
    }

    public function test_index_can_filter_by_reviewer_name(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $targetReviewer = User::factory()->create(['name' => 'Amanda Reviewer']);
        $otherReviewer = User::factory()->create(['name' => 'Budi Reviewer']);
        $reviewee = User::factory()->create(['name' => 'Reviewee User']);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $targetReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $otherReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->set('search', 'Amanda')
            ->assertSee('Amanda Reviewer')
            ->assertDontSee('Budi Reviewer');
    }

    public function test_index_can_filter_by_reviewee_name(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create(['name' => 'Reviewer User']);
        $targetReviewee = User::factory()->create(['name' => 'Citra Reviewee']);
        $otherReviewee = User::factory()->create(['name' => 'Dina Reviewee']);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $targetReviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $otherReviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->set('search', 'Citra')
            ->assertSee('Citra Reviewee')
            ->assertDontSee('Dina Reviewee');
    }

    public function test_index_can_filter_by_relation(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create(['name' => 'Reviewer User']);
        $firstReviewee = User::factory()->create(['name' => 'Peer Reviewee']);
        $secondReviewee = User::factory()->create(['name' => 'Manager Reviewee']);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $firstReviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $secondReviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->set('relation', ReviewAssignment::RELATION_PEER)
            ->assertSee('Peer Reviewee')
            ->assertDontSee('Manager Reviewee');
    }

    public function test_index_can_filter_by_status(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create(['name' => 'Reviewer User']);
        $activeReviewee = User::factory()->create(['name' => 'Active Reviewee']);
        $draftReviewee = User::factory()->create(['name' => 'Draft Reviewee']);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $activeReviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_ACTIVE,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $draftReviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->set('status', ReviewAssignment::STATUS_ACTIVE)
            ->assertSee('Active Reviewee')
            ->assertDontSee('Draft Reviewee');
    }

    public function test_reviewer_and_reviewee_must_be_different_when_relation_is_not_self(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $user = User::factory()->create();

        Livewire::test('admin.review-assignments.create')
            ->set('review_period_id', (string) $period->id)
            ->set('reviewee_id', (string) $user->id)
            ->set('status', ReviewAssignment::STATUS_DRAFT)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $user->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => '']
            ])
            ->call('save')
            ->assertHasErrors(['reviewers.0.user_id']);
    }

    public function test_reviewer_and_reviewee_must_be_same_when_relation_is_self(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create();
        $reviewee = User::factory()->create();

        Livewire::test('admin.review-assignments.create')
            ->set('review_period_id', (string) $period->id)
            ->set('reviewee_id', (string) $reviewee->id)
            ->set('status', ReviewAssignment::STATUS_DRAFT)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $reviewer->id, 'relation' => ReviewAssignment::RELATION_SELF, 'notes' => '']
            ])
            ->call('save')
            ->assertHasErrors(['reviewers.0.user_id']);
    }

    public function test_duplicate_assignment_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewer = User::factory()->create();
        $reviewee = User::factory()->create();
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.create')
            ->set('review_period_id', (string) $period->id)
            ->set('reviewee_id', (string) $reviewee->id)
            ->set('status', ReviewAssignment::STATUS_DRAFT)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $reviewer->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => '']
            ])
            ->call('save')
            ->assertHasErrors(['reviewers.0.user_id']);
    }

    public function test_auto_select_relation_works(): void
    {
        $this->actingAs($this->admin());
        
        $manager = User::factory()->create();
        $manager->assignRole('manager');

        $employee = User::factory()->create();
        $employee->assignRole('employee');

        // Test Manager -> Employee relation auto-resolves to MANAGER
        Livewire::test('admin.review-assignments.create')
            ->set('reviewee_id', (string) $employee->id)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $manager->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => '']
            ])
            ->call('autoSelectRelation', 'row1')
            ->assertSet('reviewers.0.relation', ReviewAssignment::RELATION_MANAGER);

        // Test Employee -> Manager relation auto-resolves to SUBORDINATE
        Livewire::test('admin.review-assignments.create')
            ->set('reviewee_id', (string) $manager->id)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $employee->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => '']
            ])
            ->call('autoSelectRelation', 'row1')
            ->assertSet('reviewers.0.relation', ReviewAssignment::RELATION_SUBORDINATE);

        // Test User -> Self relation auto-resolves to SELF
        Livewire::test('admin.review-assignments.create')
            ->set('reviewee_id', (string) $employee->id)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $employee->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => '']
            ])
            ->call('autoSelectRelation', 'row1')
            ->assertSet('reviewers.0.relation', ReviewAssignment::RELATION_SELF);
    }

    public function test_admin_can_add_multiple_reviewers_in_batch(): void
    {
        $this->actingAs($admin = $this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create();
        $reviewer1 = User::factory()->create();
        $reviewer2 = User::factory()->create();

        Livewire::test('admin.review-assignments.create')
            ->set('review_period_id', (string) $period->id)
            ->set('reviewee_id', (string) $reviewee->id)
            ->set('status', ReviewAssignment::STATUS_ACTIVE)
            ->set('reviewers', [
                ['id' => 'row1', 'user_id' => (string) $reviewer1->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => 'Notes 1'],
                ['id' => 'row2', 'user_id' => (string) $reviewer2->id, 'relation' => ReviewAssignment::RELATION_PEER, 'notes' => 'Notes 2']
            ])
            ->call('save')
            ->assertRedirect(route('admin.review-assignments.index'));

        $this->assertDatabaseHas('review_assignments', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'reviewer_id' => $reviewer1->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'notes' => 'Notes 1',
        ]);

        $this->assertDatabaseHas('review_assignments', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'reviewer_id' => $reviewer2->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'notes' => 'Notes 2',
        ]);
    }

    public function test_index_groups_review_assignments_by_reviewee(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create(['name' => 'Grouped Reviewee']);
        $firstReviewer = User::factory()->create(['name' => 'First Reviewer']);
        $secondReviewer = User::factory()->create(['name' => 'Second Reviewer']);

        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $firstReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $secondReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.index')
            ->assertSee('Grouped Reviewee')
            ->assertSee('First Reviewer')
            ->assertSee('Second Reviewer')
            ->assertSee('2 assignments');
    }

    public function test_edit_loads_assignments_with_same_period_and_reviewee(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create(['name' => 'Batch Reviewee']);
        $firstReviewer = User::factory()->create(['name' => 'First Reviewer']);
        $secondReviewer = User::factory()->create(['name' => 'Second Reviewer']);

        $firstAssignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $firstReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $secondReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.edit', ['reviewAssignment' => $firstAssignment])
            ->assertSet('review_period_id', (string) $period->id)
            ->assertSet('reviewee_id', (string) $reviewee->id)
            ->assertSet('reviewers.0.user_id', (string) $firstReviewer->id)
            ->assertSet('reviewers.1.user_id', (string) $secondReviewer->id);
    }

    public function test_admin_can_add_reviewer_from_edit_batch(): void
    {
        $this->actingAs($admin = $this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create();
        $firstReviewer = User::factory()->create();
        $secondReviewer = User::factory()->create();

        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $firstReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.edit', ['reviewAssignment' => $assignment])
            ->set('reviewers', [
                [
                    'id' => 'row1',
                    'assignment_id' => $assignment->id,
                    'user_id' => (string) $firstReviewer->id,
                    'relation' => ReviewAssignment::RELATION_PEER,
                    'notes' => '',
                ],
                [
                    'id' => 'row2',
                    'assignment_id' => null,
                    'user_id' => (string) $secondReviewer->id,
                    'relation' => ReviewAssignment::RELATION_MANAGER,
                    'notes' => 'New reviewer',
                ],
            ])
            ->call('save')
            ->assertRedirect(route('admin.review-assignments.index'));

        $this->assertDatabaseHas('review_assignments', [
            'review_period_id' => $period->id,
            'reviewee_id' => $reviewee->id,
            'reviewer_id' => $secondReviewer->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'notes' => 'New reviewer',
            'assigned_by' => $admin->id,
        ]);
    }

    public function test_admin_can_remove_reviewer_from_edit_batch(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create();
        $firstReviewer = User::factory()->create();
        $secondReviewer = User::factory()->create();

        $firstAssignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $firstReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);
        $secondAssignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $secondReviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_MANAGER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.edit', ['reviewAssignment' => $firstAssignment])
            ->call('removeReviewer', ''.$secondAssignment->id)
            ->set('deleted_assignment_ids', [$secondAssignment->id])
            ->set('reviewers', [
                [
                    'id' => 'row1',
                    'assignment_id' => $firstAssignment->id,
                    'user_id' => (string) $firstReviewer->id,
                    'relation' => ReviewAssignment::RELATION_PEER,
                    'notes' => '',
                ],
            ])
            ->call('save')
            ->assertRedirect(route('admin.review-assignments.index'));

        $this->assertDatabaseHas('review_assignments', ['id' => $firstAssignment->id]);
        $this->assertSoftDeleted('review_assignments', ['id' => $secondAssignment->id]);
    }

    public function test_duplicate_reviewer_in_edit_batch_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $period = $this->reviewPeriod();
        $reviewee = User::factory()->create();
        $reviewer = User::factory()->create();

        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-assignments.edit', ['reviewAssignment' => $assignment])
            ->set('reviewers', [
                [
                    'id' => 'row1',
                    'assignment_id' => $assignment->id,
                    'user_id' => (string) $reviewer->id,
                    'relation' => ReviewAssignment::RELATION_PEER,
                    'notes' => '',
                ],
                [
                    'id' => 'row2',
                    'assignment_id' => null,
                    'user_id' => (string) $reviewer->id,
                    'relation' => ReviewAssignment::RELATION_MANAGER,
                    'notes' => '',
                ],
            ])
            ->call('save')
            ->assertHasErrors(['reviewers']);
    }
}
