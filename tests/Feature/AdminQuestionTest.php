<?php

namespace Tests\Feature;

use App\Models\Competency;
use App\Models\Question;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminQuestionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_admin_can_view_questions_index(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee('Questions');
    }

    public function test_non_admin_cannot_view_questions_index(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.questions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_question(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Communication']);

        Livewire::test('admin.questions.create')
            ->set('competency_id', (string) $competency->id)
            ->set('question', 'Communicates expectations clearly.')
            ->set('type', Question::TYPE_RATING)
            ->set('weight', '2.5')
            ->set('is_active', true)
            ->call('save')
            ->assertRedirect(route('admin.questions.index'));

        $question = Question::where('question', 'Communicates expectations clearly.')->first();

        $this->assertNotNull($question);
        $this->assertTrue($question->competency->is($competency));
        $this->assertSame(Question::TYPE_RATING, $question->type);
        $this->assertSame('2.50', $question->weight);
        $this->assertTrue($question->is_active);
    }

    public function test_admin_can_update_question(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Communication']);
        $newCompetency = Competency::create(['name' => 'Leadership']);
        $question = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Communicates clearly.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);

        Livewire::test('admin.questions.edit', ['question' => $question])
            ->set('competency_id', (string) $newCompetency->id)
            ->set('question', 'Gives actionable direction.')
            ->set('type', Question::TYPE_TEXT)
            ->set('weight', '3')
            ->set('is_active', false)
            ->call('save')
            ->assertRedirect(route('admin.questions.index'));

        $question->refresh();

        $this->assertTrue($question->competency->is($newCompetency));
        $this->assertSame('Gives actionable direction.', $question->question);
        $this->assertSame(Question::TYPE_TEXT, $question->type);
        $this->assertSame('3.00', $question->weight);
        $this->assertFalse($question->is_active);
    }

    public function test_admin_can_delete_question(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Ownership']);
        $question = Question::create([
            'competency_id' => $competency->id,
            'question' => 'Takes responsibility for outcomes.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);

        Livewire::test('admin.questions.index')
            ->call('delete', $question->id);

        $this->assertSoftDeleted('questions', ['id' => $question->id]);
    }

    public function test_questions_index_can_filter_by_question_text(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Communication']);
        Question::create([
            'competency_id' => $competency->id,
            'question' => 'Communicates expectations clearly.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);
        Question::create([
            'competency_id' => $competency->id,
            'question' => 'Solves problems independently.',
            'type' => Question::TYPE_RATING,
            'weight' => 1,
            'is_active' => true,
        ]);

        Livewire::test('admin.questions.index')
            ->set('search', 'expectations')
            ->assertSee('Communicates expectations clearly.')
            ->assertDontSee('Solves problems independently.');
    }

    public function test_question_type_must_be_valid(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Communication']);

        Livewire::test('admin.questions.create')
            ->set('competency_id', (string) $competency->id)
            ->set('question', 'Communicates expectations clearly.')
            ->set('type', 'invalid')
            ->set('weight', '1')
            ->call('save')
            ->assertHasErrors(['type']);
    }

    public function test_question_weight_must_be_between_zero_and_one_hundred(): void
    {
        $this->actingAs($this->admin());
        $competency = Competency::create(['name' => 'Communication']);

        Livewire::test('admin.questions.create')
            ->set('competency_id', (string) $competency->id)
            ->set('question', 'Communicates expectations clearly.')
            ->set('type', Question::TYPE_RATING)
            ->set('weight', '101')
            ->call('save')
            ->assertHasErrors(['weight']);
    }
}
