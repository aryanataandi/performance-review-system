<?php

namespace Tests\Feature;

use App\Models\ReviewPeriod;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminReviewPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_review_periods_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.review-periods.index'))
            ->assertOk()
            ->assertSee('Review Periods');
    }

    public function test_non_admin_cannot_view_review_periods_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.review-periods.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_review_period(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.review-periods.create')
            ->set('name', 'Q1 2026 Review')
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-03-31')
            ->set('status', ReviewPeriod::STATUS_DRAFT)
            ->call('save')
            ->assertRedirect(route('admin.review-periods.index'));

        $reviewPeriod = ReviewPeriod::where('name', 'Q1 2026 Review')->first();

        $this->assertNotNull($reviewPeriod);
        $this->assertSame('2026-01-01', $reviewPeriod->start_date->format('Y-m-d'));
        $this->assertSame('2026-03-31', $reviewPeriod->end_date->format('Y-m-d'));
        $this->assertSame(ReviewPeriod::STATUS_DRAFT, $reviewPeriod->status);
    }

    public function test_admin_can_update_review_period(): void
    {
        $this->actingAs($this->admin());
        $reviewPeriod = ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-periods.edit', ['reviewPeriod' => $reviewPeriod])
            ->set('name', 'Q1 2026 Performance Review')
            ->set('start_date', '2026-01-15')
            ->set('end_date', '2026-04-15')
            ->set('status', ReviewPeriod::STATUS_ACTIVE)
            ->call('save')
            ->assertRedirect(route('admin.review-periods.index'));

        $reviewPeriod->refresh();

        $this->assertSame('Q1 2026 Performance Review', $reviewPeriod->name);
        $this->assertSame('2026-01-15', $reviewPeriod->start_date->format('Y-m-d'));
        $this->assertSame('2026-04-15', $reviewPeriod->end_date->format('Y-m-d'));
        $this->assertSame(ReviewPeriod::STATUS_ACTIVE, $reviewPeriod->status);
    }

    public function test_admin_can_delete_review_period(): void
    {
        $this->actingAs($this->admin());
        $reviewPeriod = ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-periods.index')
            ->call('delete', $reviewPeriod->id);

        $this->assertDatabaseMissing('review_periods', ['id' => $reviewPeriod->id]);
    }

    public function test_review_periods_index_can_filter_by_name(): void
    {
        $this->actingAs($this->admin());
        ReviewPeriod::create([
            'name' => 'Q1 2026 Review',
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);
        ReviewPeriod::create([
            'name' => 'Q2 2026 Review',
            'start_date' => '2026-04-01',
            'end_date' => '2026-06-30',
            'status' => ReviewPeriod::STATUS_DRAFT,
        ]);

        Livewire::test('admin.review-periods.index')
            ->set('search', 'Q1')
            ->assertSee('Q1 2026 Review')
            ->assertDontSee('Q2 2026 Review');
    }

    public function test_end_date_must_be_after_or_equal_start_date(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.review-periods.create')
            ->set('name', 'Invalid Period')
            ->set('start_date', '2026-03-31')
            ->set('end_date', '2026-01-01')
            ->set('status', ReviewPeriod::STATUS_DRAFT)
            ->call('save')
            ->assertHasErrors(['end_date']);
    }

    public function test_status_must_be_valid(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.review-periods.create')
            ->set('name', 'Invalid Status')
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-03-31')
            ->set('status', 'invalid')
            ->call('save')
            ->assertHasErrors(['status']);
    }
}
