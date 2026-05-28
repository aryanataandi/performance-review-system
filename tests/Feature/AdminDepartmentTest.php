<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDepartmentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_departments_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.departments.index'))
            ->assertOk()
            ->assertSee('Departments');
    }

    public function test_non_admin_cannot_view_departments_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.departments.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_department(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.departments.create')
            ->set('name', 'Engineering')
            ->set('description', 'Product and software engineering')
            ->call('save')
            ->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('departments', [
            'name' => 'Engineering',
            'description' => 'Product and software engineering',
        ]);
    }

    public function test_admin_can_update_department(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'HR']);

        Livewire::test('admin.departments.edit', ['department' => $department])
            ->set('name', 'Human Resources')
            ->set('description', 'People operations')
            ->call('save')
            ->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('departments', [
            'id' => $department->id,
            'name' => 'Human Resources',
            'description' => 'People operations',
        ]);
    }

    public function test_admin_can_delete_department_without_positions(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Finance']);

        Livewire::test('admin.departments.index')
            ->call('delete', $department->id);

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_admin_cannot_delete_department_with_positions(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);

        Livewire::test('admin.departments.index')
            ->call('delete', $department->id);

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_department_index_can_filter_by_department_name(): void
    {
        $this->actingAs($this->admin());
        Department::create(['name' => 'Engineering']);
        Department::create(['name' => 'Human Resources']);

        Livewire::test('admin.departments.index')
            ->set('search', 'Human')
            ->assertSee('Human Resources')
            ->assertDontSee('Engineering');
    }
}
