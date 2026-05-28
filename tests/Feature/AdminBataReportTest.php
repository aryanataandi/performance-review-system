<?php

namespace Tests\Feature;

use App\Models\BataReport;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBataReportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_bata_reports(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.bata-reports.index'))
            ->assertOk()
            ->assertSee('Bata Reports');
    }

    public function test_non_admin_cannot_view_admin_bata_reports(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.bata-reports.index'))
            ->assertForbidden();
    }

    public function test_admin_can_update_report_status_and_notes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $report = BataReport::create([
            'reporter_id' => User::factory()->create()->id,
            'reported_user_id' => User::factory()->create()->id,
            'category' => BataReport::CATEGORY_CONDUCT,
            'description' => 'Something happened.',
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'status' => BataReport::STATUS_SUBMITTED,
        ]);

        Livewire::test('admin.bata-reports.edit', ['bataReport' => $report])
            ->set('status', BataReport::STATUS_REVIEWING)
            ->set('admin_notes', 'Under review')
            ->call('save')
            ->assertRedirect(route('admin.bata-reports.index'));

        $this->assertDatabaseHas('bata_reports', [
            'id' => $report->id,
            'status' => BataReport::STATUS_REVIEWING,
            'admin_notes' => 'Under review',
            'reviewed_by' => $admin->id,
        ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $report = BataReport::create([
            'reporter_id' => User::factory()->create()->id,
            'reported_user_id' => User::factory()->create()->id,
            'category' => BataReport::CATEGORY_CONDUCT,
            'description' => 'Something happened.',
            'week_start_date' => now()->startOfWeek()->toDateString(),
            'status' => BataReport::STATUS_SUBMITTED,
        ]);

        Livewire::test('admin.bata-reports.edit', ['bataReport' => $report])
            ->set('status', 'invalid')
            ->call('save')
            ->assertHasErrors(['status']);
    }
}
