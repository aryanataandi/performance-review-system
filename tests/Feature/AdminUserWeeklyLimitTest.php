<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserWeeklyLimit;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserWeeklyLimitTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_weekly_limits_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.user-weekly-limits.index'))
            ->assertOk()
            ->assertSee('Cendol/Bata Limits');
    }

    public function test_non_admin_cannot_view_weekly_limits_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.user-weekly-limits.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_weekly_limit(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create();

        Livewire::test('admin.user-weekly-limits.create')
            ->set('user_id', (string) $user->id)
            ->set('cendol_limit_per_week', '7')
            ->set('bata_limit_per_week', '3')
            ->set('is_active', true)
            ->set('notes', 'Special limits')
            ->call('save')
            ->assertRedirect(route('admin.user-weekly-limits.index'));

        $this->assertDatabaseHas('user_weekly_limits', [
            'user_id' => $user->id,
            'cendol_limit_per_week' => 7,
            'bata_limit_per_week' => 3,
        ]);
    }

    public function test_admin_can_update_weekly_limit(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create();
        $limit = UserWeeklyLimit::create([
            'user_id' => $user->id,
            'cendol_limit_per_week' => 5,
            'bata_limit_per_week' => 2,
            'is_active' => true,
        ]);

        Livewire::test('admin.user-weekly-limits.edit', ['userWeeklyLimit' => $limit])
            ->set('cendol_limit_per_week', '9')
            ->set('bata_limit_per_week', '4')
            ->set('is_active', false)
            ->set('notes', 'Updated')
            ->call('save')
            ->assertRedirect(route('admin.user-weekly-limits.index'));

        $this->assertDatabaseHas('user_weekly_limits', [
            'id' => $limit->id,
            'cendol_limit_per_week' => 9,
            'bata_limit_per_week' => 4,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_soft_delete_weekly_limit(): void
    {
        $this->actingAs($this->admin());
        $limit = UserWeeklyLimit::create([
            'user_id' => User::factory()->create()->id,
            'cendol_limit_per_week' => 5,
            'bata_limit_per_week' => 2,
            'is_active' => true,
        ]);

        Livewire::test('admin.user-weekly-limits.index')
            ->call('delete', $limit->id);

        $this->assertSoftDeleted('user_weekly_limits', ['id' => $limit->id]);
    }

    public function test_duplicate_user_limit_is_rejected(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create();
        UserWeeklyLimit::create([
            'user_id' => $user->id,
            'cendol_limit_per_week' => 5,
            'bata_limit_per_week' => 2,
            'is_active' => true,
        ]);

        Livewire::test('admin.user-weekly-limits.create')
            ->set('user_id', (string) $user->id)
            ->set('cendol_limit_per_week', '7')
            ->set('bata_limit_per_week', '3')
            ->call('save')
            ->assertHasErrors(['user_id']);
    }

    public function test_negative_limit_is_rejected(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.user-weekly-limits.create')
            ->set('user_id', (string) User::factory()->create()->id)
            ->set('cendol_limit_per_week', '-1')
            ->set('bata_limit_per_week', '1')
            ->call('save')
            ->assertHasErrors(['cendol_limit_per_week']);
    }
}
