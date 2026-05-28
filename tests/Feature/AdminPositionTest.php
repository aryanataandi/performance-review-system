<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPositionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_positions_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Positions');
    }

    public function test_non_admin_cannot_view_positions_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.positions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_position_with_department(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);

        Livewire::test('admin.positions.create')
            ->set('department_id', (string) $department->id)
            ->set('name', 'Software Engineer')
            ->set('description', 'Builds software')
            ->call('save')
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseHas('positions', [
            'department_id' => $department->id,
            'name' => 'Software Engineer',
            'description' => 'Builds software',
        ]);
    }

    public function test_admin_can_update_position(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Developer']);

        Livewire::test('admin.positions.edit', ['position' => $position])
            ->set('name', 'Software Engineer')
            ->set('description', 'Builds software')
            ->call('save')
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseHas('positions', [
            'id' => $position->id,
            'name' => 'Software Engineer',
            'description' => 'Builds software',
        ]);
    }

    public function test_admin_can_delete_position_without_users(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);

        Livewire::test('admin.positions.index')
            ->call('delete', $position->id);

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }

    public function test_admin_cannot_delete_position_assigned_to_users(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);
        User::factory()->create(['position_id' => $position->id]);

        Livewire::test('admin.positions.index')
            ->call('delete', $position->id);

        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }

    public function test_positions_index_can_filter_by_position_name(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);
        Position::create(['department_id' => $department->id, 'name' => 'QA Analyst']);

        Livewire::test('admin.positions.index')
            ->set('search', 'Software')
            ->assertSee('Software Engineer')
            ->assertDontSee('QA Analyst');
    }

    public function test_positions_pagination_uses_theme_aware_classes(): void
    {
        $this->actingAs($this->admin());

        $department = Department::create(['name' => 'Engineering']);

        for ($i = 1; $i <= 11; $i++) {
            Position::create([
                'department_id' => $department->id,
                'name' => 'Position '.$i,
            ]);
        }

        Livewire::test('admin.positions.index')
            ->assertSeeHtml('aria-label="Pagination Navigation"')
            ->assertDontSee('dark:', false)
            ->assertSee('join', false);
    }
}
