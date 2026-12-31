<?php

namespace Tests\Feature;

use App\Models\Intention;
use App\Models\Strategy;
use App\Models\User;
use App\Services\Workflows\WorkflowRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The Inertia web side of loop CRUD — the write endpoints the list/detail
 * screens (Tasks 19–20) post to. Reads are served by those screens and by the
 * JSON API; here we verify the writes go through the same shared Actions and
 * respect ownership.
 */
class IntentionWebCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Morning pages',
            'description' => 'Write three pages by hand after coffee.',
            'type' => Intention::TYPE_BUILD,
            'cue' => 'Coffee finishes brewing',
            'craving' => 'A clear head before the day starts',
            'response' => 'Write three longhand pages',
            'reward' => 'Feeling unblocked and calm',
        ], $overrides);
    }

    public function test_guests_cannot_create_loops(): void
    {
        $this->post('/loops', $this->payload())->assertRedirect('/login');
    }

    public function test_store_creates_a_loop_and_redirects(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/loops', $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('intentions', [
            'user_id' => $user->id,
            'title' => 'Morning pages',
        ]);
    }

    public function test_create_renders_the_new_loop_form(): void
    {
        $this->withoutVite()
            ->actingAs(User::factory()->create())
            ->get('/loops/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('loops/create'));
    }

    public function test_guests_cannot_open_the_new_loop_form(): void
    {
        $this->get('/loops/create')->assertRedirect('/login');
    }

    public function test_store_redirects_to_the_new_loop(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/loops', $this->payload());

        $intention = $user->intentions()->sole();
        $response->assertRedirect("/loops/{$intention->id}");
    }

    public function test_store_with_a_first_experiment_writes_version_one_and_its_action(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);

        $this->actingAs($user)
            ->post('/loops', $this->payload([
                'strategy' => [
                    'intervention_point' => Strategy::POINT_CUE,
                    'approach' => 'Notebook on the coffee machine',
                    'rationale' => 'The cue is reliable; the notebook is not.',
                ],
                'action' => [
                    'title' => 'Write three pages',
                    'kind' => 'clock',
                    'time' => '07:30',
                    'recurrence' => 'daily',
                ],
            ]))
            ->assertSessionHasNoErrors();

        $intention = $user->intentions()->sole();
        $this->assertSame(Intention::STATUS_ACTIVE, $intention->status);
        $this->assertSame('user', $intention->metadata['authored_by']);

        $strategy = $intention->activeStrategy;
        $this->assertSame(1, $strategy->version);
        $this->assertSame(Strategy::POINT_CUE, $strategy->intervention_point);
        $this->assertSame(Strategy::REASON_INITIAL, $strategy->change_reason);

        $action = $intention->actions()->sole();
        $this->assertSame($strategy->id, $action->strategy_id);
        $this->assertSame('Write three pages', $action->title);
        $this->assertSame('daily', $action->recurrence);
        $this->assertSame('clock', $action->metadata['schedule_kind']);
    }

    public function test_store_with_an_anchored_first_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/loops', $this->payload([
                'strategy' => ['intervention_point' => Strategy::POINT_RESPONSE, 'approach' => 'One page only'],
                'action' => ['title' => 'Write one page', 'kind' => 'anchored', 'anchor' => 'After coffee'],
            ]))
            ->assertSessionHasNoErrors();

        $action = $user->intentions()->sole()->actions()->sole();
        $this->assertSame('After coffee', $action->metadata['anchor']);
    }

    public function test_store_with_a_first_experiment_and_no_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/loops', $this->payload([
                'strategy' => ['intervention_point' => Strategy::POINT_CRAVING, 'approach' => 'Name the want first'],
            ]))
            ->assertSessionHasNoErrors();

        $intention = $user->intentions()->sole();
        $this->assertNotNull($intention->activeStrategy);
        $this->assertSame(0, $intention->actions()->count());
    }

    public function test_store_keeps_the_chosen_workflow_alongside_a_first_experiment(): void
    {
        $user = User::factory()->create();
        $workflow = app(WorkflowRegistry::class)->names()[0];

        $this->actingAs($user)
            ->post('/loops', $this->payload([
                'workflow' => $workflow,
                'strategy' => ['intervention_point' => Strategy::POINT_CUE, 'approach' => 'Bag by the door'],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($workflow, $user->intentions()->sole()->workflow);
    }

    public function test_store_rejects_an_action_without_a_first_experiment(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/loops/create')
            ->post('/loops', $this->payload([
                'action' => ['title' => 'Write', 'kind' => 'anchored', 'anchor' => 'After coffee'],
            ]))
            ->assertRedirect('/loops/create')
            ->assertSessionHasErrors('action');

        $this->assertSame(0, $user->intentions()->count());
    }

    public function test_store_validates_the_first_experiment_and_action(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/loops/create')
            ->post('/loops', $this->payload([
                'strategy' => ['intervention_point' => 'elsewhere', 'approach' => ''],
                'action' => ['title' => 'Write', 'kind' => 'clock'],
            ]))
            ->assertRedirect('/loops/create')
            ->assertSessionHasErrors(['strategy.intervention_point', 'strategy.approach', 'action.time']);

        $this->assertSame(0, $user->intentions()->count());
    }

    public function test_store_validates_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/dashboard')
            ->post('/loops', $this->payload(['title' => '']))
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('title');
    }

    public function test_update_changes_the_loop_and_redirects(): void
    {
        $user = User::factory()->create();
        $intention = Intention::factory()->for($user)->create(['title' => 'Old']);

        $this->actingAs($user)
            ->patch("/loops/{$intention->id}", ['title' => 'New'])
            ->assertRedirect();

        $this->assertSame('New', $intention->fresh()->title);
    }

    public function test_update_forbids_another_users_loop(): void
    {
        $intention = Intention::factory()->create(['title' => 'Old']);

        $this->actingAs(User::factory()->create())
            ->patch("/loops/{$intention->id}", ['title' => 'New'])
            ->assertForbidden();

        $this->assertSame('Old', $intention->fresh()->title);
    }

    public function test_destroy_deletes_the_loop_and_redirects(): void
    {
        $user = User::factory()->create();
        $intention = Intention::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete("/loops/{$intention->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('intentions', ['id' => $intention->id]);
    }

    public function test_destroy_forbids_another_users_loop(): void
    {
        $intention = Intention::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete("/loops/{$intention->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('intentions', ['id' => $intention->id]);
    }

    /**
     * The controls sit in settings at the foot of the page and what they change
     * is at the top, so each save says what it did.
     *
     * @param  array<string, string>  $payload
     */
    #[DataProvider('confirmedUpdates')]
    public function test_an_update_says_what_it_did(array $payload, string $message): void
    {
        $user = User::factory()->create();
        $intention = Intention::factory()->for($user)->create();

        $this->actingAs($user)
            ->patch("/loops/{$intention->id}", $payload)
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => $message]);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function confirmedUpdates(): array
    {
        return [
            'edit' => [['title' => 'New'], 'Loop updated.'],
            'pause' => [['status' => Intention::STATUS_PAUSED], 'Loop paused.'],
            'archive' => [['status' => Intention::STATUS_ARCHIVED], 'Loop archived.'],
            'activate' => [['status' => Intention::STATUS_ACTIVE], 'Loop activated.'],
        ];
    }
}
