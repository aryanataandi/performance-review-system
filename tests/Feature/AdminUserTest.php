<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_users_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Users');
    }

    public function test_non_admin_cannot_view_users_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);

        Livewire::test('admin.users.create')
            ->set('name', 'Test Employee')
            ->set('username', 'test_employee')
            ->set('email', 'test.employee@example.com')
            ->set('password', 'password123')
            ->set('position_id', (string) $position->id)
            ->set('roles', ['employee'])
            ->call('save')
            ->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'test.employee@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame($position->id, $user->position_id);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertTrue($user->hasRole('employee'));
    }

    public function test_admin_can_update_user(): void
    {
        $this->actingAs($this->admin());
        $department = Department::create(['name' => 'Engineering']);
        $position = Position::create(['department_id' => $department->id, 'name' => 'Software Engineer']);
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'password' => Hash::make('old-password'),
        ]);

        Livewire::test('admin.users.edit', ['user' => $user])
            ->set('name', 'Updated Employee')
            ->set('username', 'updated_employee')
            ->set('email', 'updated@example.com')
            ->set('password', '')
            ->set('position_id', (string) $position->id)
            ->set('roles', ['manager'])
            ->call('save')
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();

        $this->assertSame('Updated Employee', $user->name);
        $this->assertSame('updated_employee', $user->username);
        $this->assertSame('updated@example.com', $user->email);
        $this->assertSame($position->id, $user->position_id);
        $this->assertTrue(Hash::check('old-password', $user->password));
        $this->assertTrue($user->hasRole('manager'));
    }

    public function test_admin_can_soft_delete_user_after_confirmation(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create();

        Livewire::test('admin.users.index')
            ->call('confirmDelete', $user->id)
            ->assertSet('confirmingUserDeletion', true)
            ->assertSet('deletingUserId', $user->id)
            ->call('delete')
            ->assertSet('confirmingUserDeletion', false)
            ->assertSet('deletingUserId', null);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNull(User::find($user->id));
        $this->assertNotNull(User::withTrashed()->find($user->id));
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        Livewire::test('admin.users.index')
            ->call('confirmDelete', $admin->id)
            ->assertSet('confirmingUserDeletion', false)
            ->assertSet('deletingUserId', null);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }

    public function test_users_index_can_filter_by_name_username_or_email(): void
    {
        $this->actingAs($this->admin());
        User::factory()->create([
            'name' => 'Jane Filter',
            'username' => 'jane_filter',
            'email' => 'jane.filter@example.com',
        ]);
        User::factory()->create([
            'name' => 'Bob Hidden',
            'username' => 'bob_hidden',
            'email' => 'bob.hidden@example.com',
        ]);

        Livewire::test('admin.users.index')
            ->set('search', 'jane_filter')
            ->assertSee('Jane Filter')
            ->assertDontSee('Bob Hidden')
            ->set('search', 'jane.filter@example.com')
            ->assertSee('Jane Filter')
            ->assertDontSee('Bob Hidden');
    }
}
