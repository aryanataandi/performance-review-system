<?php

namespace Tests\Feature;

use App\Models\Cendol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CendolTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_cendol_index(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('cendols.index'))
            ->assertOk()
            ->assertSee('Beri Cendol');
    }

    public function test_authenticated_user_can_create_cendol(): void
    {
        $giver = User::factory()->create();
        $receiver = User::factory()->create();

        $this->actingAs($giver);

        Livewire::test('cendols.create')
            ->set('receiver_id', (string) $receiver->id)
            ->set('category', Cendol::CATEGORY_TEAMWORK)
            ->set('message', 'Excellent collaboration during the sprint.')
            ->call('save')
            ->assertRedirect(route('cendols.index'));

        $this->assertDatabaseHas('cendols', [
            'giver_id' => $giver->id,
            'receiver_id' => $receiver->id,
            'category' => Cendol::CATEGORY_TEAMWORK,
        ]);
    }

    public function test_user_cannot_give_cendol_to_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('cendols.create')
            ->set('receiver_id', (string) $user->id)
            ->set('category', Cendol::CATEGORY_TEAMWORK)
            ->set('message', 'Self praise.')
            ->call('save')
            ->assertHasErrors(['receiver_id']);
    }

    public function test_default_weekly_cendol_limit_value_is_available(): void
    {
        $this->assertSame(5, \App\Models\UserWeeklyLimit::DEFAULT_CENDOL_LIMIT);
    }

    public function test_guest_cannot_access_cendol_pages(): void
    {
        $this->get(route('cendols.index'))->assertRedirect(route('login'));
        $this->get(route('cendols.create'))->assertRedirect(route('login'));
    }
}
