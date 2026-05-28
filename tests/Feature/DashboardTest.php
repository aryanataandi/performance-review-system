<?php

namespace Tests\Feature;

use App\Exports\EmployeeReviewReportExport;
use App\Models\Competency;
use App\Models\Department;
use App\Models\Position;
use App\Models\Question;
use App\Models\ReviewAssignment;
use App\Models\ReviewPeriod;
use App\Models\ReviewRelationWeight;
use App\Models\ReviewResponse;
use App\Models\User;
use App\Services\ReviewScoreCalculator;
use Database\Seeders\ReviewRelationWeightSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_guest_cannot_view_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_displays_employee_review_report(): void
    {
        $department = Department::create(['name' => 'People Operations']);
        $position = Position::create([
            'department_id' => $department->id,
            'name' => 'HR Specialist',
        ]);
        $reviewee = User::factory()->create([
            'name' => 'Reviewed Employee',
            'position_id' => $position->id,
        ]);
        $reviewer = User::factory()->create();
        $period = ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);
        $competency = Competency::create(['name' => 'Ownership']);
        $question = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Takes ownership of outcomes.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $reviewer->id,
            'reviewee_id' => $reviewee->id,
            'relation' => ReviewAssignment::RELATION_PEER,
            'status' => ReviewAssignment::STATUS_COMPLETED,
        ]);

        ReviewResponse::create([
            'review_assignment_id' => $assignment->id,
            'question_id' => $question->id,
            'score' => 4.5,
            'comment' => 'Strong contribution.',
        ]);
        $this->seed(ReviewRelationWeightSeeder::class);
        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->actingAs($reviewee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Reviewed Employee')
            ->assertSee('People Operations')
            ->assertSee('4.50');
    }

    public function test_dashboard_displays_weighted_final_score_from_relation_weights(): void
    {
        ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_MANAGER,
            'weight' => 50,
            'is_active' => true,
        ]);
        ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_PEER,
            'weight' => 30,
            'is_active' => true,
        ]);
        ReviewRelationWeight::create([
            'reviewer_relation' => ReviewAssignment::RELATION_SELF,
            'weight' => 20,
            'is_active' => true,
        ]);

        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create([
            'department_id' => $department->id,
            'name' => 'Backend Engineer',
        ]);
        $reviewee = User::factory()->create([
            'name' => 'Weighted Employee',
            'position_id' => $position->id,
        ]);
        $period = ReviewPeriod::create([
            'name' => 'Q2 2026 Review',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);

        $this->createCompletedReviewForRelation($period, $reviewee, ReviewAssignment::RELATION_MANAGER, 5);
        $this->createCompletedReviewForRelation($period, $reviewee, ReviewAssignment::RELATION_PEER, 3);
        $this->createCompletedReviewForRelation($period, $reviewee, ReviewAssignment::RELATION_SELF, 4);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);

        $this->actingAs($reviewee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Weighted Employee')
            ->assertSee('5.00')
            ->assertSee('3.00')
            ->assertSee('4.00')
            ->assertSee('4.20');
    }

    public function test_dashboard_export_excel_can_be_downloaded(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('dashboard.export'));

        $response->assertOk();

        $this->assertStringContainsString(
            'attachment',
            (string) $response->headers->get('content-disposition'),
        );
        $this->assertStringContainsString(
            'employee-review-report.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_employee_only_sees_own_review_report_and_no_cendol_bata_dashboard_data(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ReviewRelationWeightSeeder::class);

        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Developer']);
        $employee = User::factory()->create(['name' => 'Own Employee', 'position_id' => $position->id]);
        $otherEmployee = User::factory()->create(['name' => 'Other Employee', 'position_id' => $position->id]);
        $employee->assignRole('employee');
        $otherEmployee->assignRole('employee');

        $this->createCompletedReviewFor($employee, 4.25);
        $this->createCompletedReviewFor($otherEmployee, 3.5);

        $this->actingAs($employee)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Own Employee')
            ->assertSee('4.25')
            ->assertDontSee('Other Employee')
            ->assertDontSee('Cendol vs Bata')
            ->assertDontSee('Recognition and report volume.');
    }

    public function test_manager_sees_employee_reports_in_same_department_only(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ReviewRelationWeightSeeder::class);

        $engineering = Department::create(['name' => 'Engineering']);
        $finance = Department::create(['name' => 'Finance']);
        $managerPosition = Position::create(['department_id' => $engineering->id, 'name' => 'Engineering Manager']);
        $engineerPosition = Position::create(['department_id' => $engineering->id, 'name' => 'Engineer']);
        $financePosition = Position::create(['department_id' => $finance->id, 'name' => 'Finance Staff']);
        $manager = User::factory()->create(['name' => 'Engineering Manager', 'position_id' => $managerPosition->id]);
        $sameDepartmentEmployee = User::factory()->create(['name' => 'Same Department Employee', 'position_id' => $engineerPosition->id]);
        $otherDepartmentEmployee = User::factory()->create(['name' => 'Other Department Employee', 'position_id' => $financePosition->id]);
        $manager->assignRole('manager');
        $sameDepartmentEmployee->assignRole('employee');
        $otherDepartmentEmployee->assignRole('employee');

        $this->createCompletedReviewFor($manager, 5);
        $this->createCompletedReviewFor($sameDepartmentEmployee, 4.75);
        $this->createCompletedReviewFor($otherDepartmentEmployee, 3.25);

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Same Department Employee')
            ->assertSee('4.75')
            ->assertDontSee('5.00')
            ->assertDontSee('Other Department Employee')
            ->assertDontSee('Cendol vs Bata');
    }

    public function test_employee_export_only_contains_own_visible_data(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ReviewRelationWeightSeeder::class);

        $department = Department::create(['name' => 'Product']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Product Analyst']);
        $employee = User::factory()->create(['name' => 'Export Own Employee', 'position_id' => $position->id]);
        $otherEmployee = User::factory()->create(['name' => 'Export Other Employee', 'position_id' => $position->id]);
        $employee->assignRole('employee');
        $otherEmployee->assignRole('employee');

        $this->createCompletedReviewFor($employee, 4);
        $this->createCompletedReviewFor($otherEmployee, 2);

        $employees = (new EmployeeReviewReportExport($employee))->collection();

        $this->assertTrue($employees->pluck('name')->contains('Export Own Employee'));
        $this->assertFalse($employees->pluck('name')->contains('Export Other Employee'));
    }

    public function test_manager_export_only_contains_same_department_employee_data(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ReviewRelationWeightSeeder::class);

        $engineering = Department::create(['name' => 'Data Engineering']);
        $support = Department::create(['name' => 'Support']);
        $managerPosition = Position::create(['department_id' => $engineering->id, 'name' => 'Data Manager']);
        $engineerPosition = Position::create(['department_id' => $engineering->id, 'name' => 'Data Engineer']);
        $supportPosition = Position::create(['department_id' => $support->id, 'name' => 'Support Staff']);
        $manager = User::factory()->create(['name' => 'Export Manager', 'position_id' => $managerPosition->id]);
        $sameDepartmentEmployee = User::factory()->create(['name' => 'Export Same Department', 'position_id' => $engineerPosition->id]);
        $otherDepartmentEmployee = User::factory()->create(['name' => 'Export Other Department', 'position_id' => $supportPosition->id]);
        $manager->assignRole('manager');
        $sameDepartmentEmployee->assignRole('employee');
        $otherDepartmentEmployee->assignRole('employee');

        $this->createCompletedReviewFor($manager, 5);
        $this->createCompletedReviewFor($sameDepartmentEmployee, 4);
        $this->createCompletedReviewFor($otherDepartmentEmployee, 3);

        $employees = (new EmployeeReviewReportExport($manager))->collection();

        $this->assertTrue($employees->pluck('name')->contains('Export Same Department'));
        $this->assertFalse($employees->pluck('name')->contains('Export Manager'));
        $this->assertFalse($employees->pluck('name')->contains('Export Other Department'));
    }

    private function createCompletedReviewFor(User $reviewee, float $score): void
    {
        $period = ReviewPeriod::firstOrCreate(
            ['name' => 'Q1 2026 Review'],
            [
                'start_date' => '2026-01-01',
                'end_date' => '2026-03-31',
                'status' => ReviewPeriod::STATUS_DRAFT,
            ],
        );
        $this->createCompletedReviewForRelation($period, $reviewee, ReviewAssignment::RELATION_PEER, $score);

        app(ReviewScoreCalculator::class)->recalculateSummary($period->id, $reviewee->id);
    }

    private function createCompletedReviewForRelation(ReviewPeriod $period, User $reviewee, string $relation, float $score): void
    {
        $competency = Competency::firstOrCreate(['name' => 'Ownership']);
        $question = Question::firstOrCreate(
            ['question' => 'Takes ownership of outcomes.'],
            [
                'competency_id' => $competency->id,
                'type' => Question::TYPE_RATING,
                'weight' => 1,
                'is_active' => true,
            ],
        );
        $assignment = ReviewAssignment::create([
            'review_period_id' => $period->id,
            'reviewer_id' => $relation === ReviewAssignment::RELATION_SELF ? $reviewee->id : User::factory()->create()->id,
            'reviewee_id' => $reviewee->id,
            'relation' => $relation,
            'status' => ReviewAssignment::STATUS_COMPLETED,
        ]);

        ReviewResponse::create([
            'review_assignment_id' => $assignment->id,
            'question_id' => $question->id,
            'score' => $score,
            'comment' => 'Reviewed.',
        ]);
    }
}
