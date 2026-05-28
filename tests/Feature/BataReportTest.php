<?php

namespace Tests\Feature;

use App\Models\BataReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BataReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_own_bata_reports(): void
    {
        $reporter = User::factory()->create();
        $reported = User::factory()->create();
        BataReport::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reported->id,
            'category' => BataReport::CATEGORY_CONDUCT,
            'description' => 'Test report.',
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'status' => BataReport::STATUS_SUBMITTED,
        ]);

        $this->actingAs($reporter)
            ->get(route('bata-reports.index'))
            ->assertOk()
            ->assertSee('Beri Bata')
            ->assertSee($reported->name);
    }

    public function test_authenticated_user_can_create_bata_report(): void
    {
        $reporter = User::factory()->create();
        $reported = User::factory()->create();

        $this->actingAs($reporter);

        Livewire::test('bata-reports.create')
            ->set('reported_user_id', (string) $reported->id)
            ->set('category', BataReport::CATEGORY_CONDUCT)
            ->set('description', 'Potential code of conduct issue.')
            ->call('save')
            ->assertRedirect(route('bata-reports.index'));

        $this->assertDatabaseHas('bata_reports', [
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reported->id,
            'category' => BataReport::CATEGORY_CONDUCT,
            'status' => BataReport::STATUS_SUBMITTED,
        ]);
    }

    public function test_user_cannot_report_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('bata-reports.create')
            ->set('reported_user_id', (string) $user->id)
            ->set('category', BataReport::CATEGORY_CONDUCT)
            ->set('description', 'Self report.')
            ->call('save')
            ->assertHasErrors(['reported_user_id']);
    }

    public function test_default_weekly_bata_limit_value_is_available(): void
    {
        $this->assertSame(2, \App\Models\UserWeeklyLimit::DEFAULT_BATA_LIMIT);
    }

    public function test_user_cannot_see_other_users_bata_reports(): void
    {
        $viewer = User::factory()->create();
        $otherReporter = User::factory()->create();
        $reported = User::factory()->create(['name' => 'Hidden User']);
        BataReport::create([
            'reporter_id' => $otherReporter->id,
            'reported_user_id' => $reported->id,
            'category' => BataReport::CATEGORY_CONDUCT,
            'description' => 'Hidden report.',
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'status' => BataReport::STATUS_SUBMITTED,
        ]);

        $this->actingAs($viewer)
            ->get(route('bata-reports.index'))
            ->assertOk()
            ->assertDontSee('Hidden User');
    }

    public function test_guest_cannot_access_bata_pages(): void
    {
        $this->get(route('bata-reports.index'))->assertRedirect(route('login'));
        $this->get(route('bata-reports.create'))->assertRedirect(route('login'));
    }
}
