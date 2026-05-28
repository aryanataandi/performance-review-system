<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCompetencyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_competencies_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.competencies.index'))
            ->assertOk()
            ->assertSee('Competencies');
    }

    public function test_non_admin_cannot_view_competencies_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.competencies.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_competency(): void
    {
        $this->actingAs($this->admin());

        Livewire::test('admin.competencies.create')
            ->set('name', 'Communication')
            ->set('description', 'Clear and effective workplace communication')
            ->call('save')
            ->assertRedirect(route('admin.competencies.index'));

        $this->assertDatabaseHas('competencies', [
            'name' => 'Communication',
            'description' => 'Clear and effective workplace communication',
        ]);
    }

    public function test_admin_can_update_competency(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Teamwork']);

        Livewire::test('admin.competencies.edit', ['competency' => $competency])
            ->set('name', 'Collaboration')
            ->set('description', 'Works effectively with others')
            ->call('save')
            ->assertRedirect(route('admin.competencies.index'));

        $this->assertDatabaseHas('competencies', [
            'id' => $competency->id,
            'name' => 'Collaboration',
            'description' => 'Works effectively with others',
        ]);
    }

    public function test_admin_can_delete_competency_without_questions(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Ownership']);

        Livewire::test('admin.competencies.index')
            ->call('delete', $competency->id);

        $this->assertSoftDeleted('competencies', ['id' => $competency->id]);
    }

    public function test_admin_cannot_delete_competency_with_questions(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Leadership']);
        Question::create([
            'competency_id' => $competency->id,
            'question' => 'Provides useful direction to the team.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);

        Livewire::test('admin.competencies.index')
            ->call('delete', $competency->id);

        $this->assertDatabaseHas('competencies', [
            'id' => $competency->id,
            'deleted_at' => null,
        ]);
    }

    public function test_competencies_index_can_filter_by_name(): void
    {
        $this->actingAs($this->admin());
        Competency::create(['name' => 'Communication']);
        Competency::create(['name' => 'Problem Solving']);

        Livewire::test('admin.competencies.index')
            ->set('search', 'Problem')
            ->assertSee('Problem Solving')
            ->assertDontSee('Communication');
    }
}
