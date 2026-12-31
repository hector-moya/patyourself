<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\Strategy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What a form says when something in it is missing.
 *
 * Laravel's own wording names the field as the code does — "The anchor field is
 * required when kind is anchored." — and none of those words are on the screen.
 * Every box a person can leave empty answers in the screen's words instead.
 */
class FormMessagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Intention $loop;

    private Action $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->loop = Intention::factory()->for($this->user)->withWorkflow('gym')->create();
        $strategy = Strategy::factory()->for($this->loop, 'intention')->create([
            'version' => 1,
            'status' => Strategy::STATUS_ACTIVE,
        ]);
        $this->action = Action::factory()->for($this->loop, 'intention')->for($strategy)->create([
            'status' => Action::STATUS_ACTIVE,
        ]);
        $this->actingAs($this->user);
    }

    public function test_adding_an_action(): void
    {
        $url = route('loops.actions.store', $this->loop);

        $this->post($url, ['title' => '', 'kind' => 'clock', 'time' => ''])
            ->assertSessionHasErrors(['title' => 'Say what to do.', 'time' => 'Pick a time.']);

        $this->post($url, ['title' => 'Walk', 'kind' => 'anchored', 'anchor' => ''])
            ->assertSessionHasErrors(['anchor' => 'Say what it comes after.']);
    }

    public function test_editing_an_action(): void
    {
        $url = route('actions.update', $this->action);

        $this->patch($url, ['title' => '', 'kind' => 'clock', 'time' => ''])
            ->assertSessionHasErrors(['title' => 'Say what to do.', 'time' => 'Pick a time.']);

        $this->patch($url, ['title' => 'Walk', 'kind' => 'anchored', 'anchor' => ''])
            ->assertSessionHasErrors(['anchor' => 'Say what it comes after.']);
    }

    public function test_starting_the_next_experiment(): void
    {
        $url = route('loops.experiments.store', $this->loop);

        $this->post($url, [
            'intervention_point' => Strategy::POINT_CUE,
            'approach' => '',
            'review_after_days' => 400,
            'cadence' => 'change',
            'action_title' => '',
            'action_kind' => 'clock',
            'action_time' => '',
        ])->assertSessionHasErrors([
            'approach' => 'Say what you will try.',
            'review_after_days' => 'Keep it to a year: 365 days at most.',
            'action_title' => 'Say what to do.',
            'action_time' => 'Pick a time.',
        ]);

        $this->post($url, [
            'intervention_point' => Strategy::POINT_CUE,
            'approach' => 'Put the shoes by the door.',
            'cadence' => 'change',
            'action_title' => 'Walk',
            'action_kind' => 'anchored',
            'action_anchor' => '',
        ])->assertSessionHasErrors(['action_anchor' => 'Say what it comes after.']);
    }

    /**
     * The boxes on this form are `required` in the browser, which takes a few
     * spaces for an answer. The server trims them away.
     */
    public function test_creating_a_loop(): void
    {
        $blank = [
            'title' => ' ',
            'type' => Intention::TYPE_BUILD,
            'cue' => ' ',
            'craving' => ' ',
            'response' => ' ',
            'reward' => ' ',
            'strategy' => ['intervention_point' => Strategy::POINT_CUE, 'approach' => ' '],
        ];

        $this->post(route('loops.store'), [...$blank, 'action' => ['title' => ' ', 'kind' => 'clock', 'time' => '']])
            ->assertSessionHasErrors([
                'title' => 'Give the loop a name.',
                'cue' => 'Say what sets it off.',
                'craving' => 'Say what you are after.',
                'response' => 'Say what you do.',
                'reward' => 'Say what you get from it.',
                'strategy.approach' => 'Say what you will try.',
                'action.title' => 'Say what to do.',
                'action.time' => 'Pick a time.',
            ]);

        $this->post(route('loops.store'), [...$blank, 'action' => ['title' => 'Walk', 'kind' => 'anchored', 'anchor' => ' ']])
            ->assertSessionHasErrors(['action.anchor' => 'Say what it comes after.']);
    }

    public function test_editing_a_loop(): void
    {
        $this->patch(route('loops.update', $this->loop), [
            'title' => ' ',
            'cue' => ' ',
            'craving' => ' ',
            'response' => ' ',
            'reward' => ' ',
        ])->assertSessionHasErrors([
            'title' => 'Give the loop a name.',
            'cue' => 'Say what sets it off.',
            'craving' => 'Say what you are after.',
            'response' => 'Say what you do.',
            'reward' => 'Say what you get from it.',
        ]);
    }

    /**
     * The dashboard logs against the action, catch-up against the occasion.
     */
    #[DataProvider('logRoutes')]
    public function test_logging_that_it_did_not_hold(string $route): void
    {
        $occurrence = Occurrence::factory()->for($this->action)->create();

        $this->post(route($route, $route === 'actions.logs.store' ? $this->action : $occurrence), [
            'outcome' => 'failed',
            'reason' => '',
        ])->assertSessionHasErrors(['reason' => 'Say what got in the way.']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function logRoutes(): array
    {
        return [
            'on the action' => ['actions.logs.store'],
            'on the occasion' => ['occurrences.logs.store'],
        ];
    }

    public function test_adding_a_note(): void
    {
        $this->post(route('loops.notes.store', $this->loop), ['body' => ''])
            ->assertSessionHasErrors(['body' => 'Write something first.']);
    }

    public function test_recording_a_set(): void
    {
        $occurrence = Occurrence::factory()->for($this->action)->create();

        $this->post(route('occurrences.sets.store', $occurrence), [
            'exercise_id' => Exercise::factory()->create()->id,
            'reps' => '',
        ])->assertSessionHasErrors(['reps' => 'Enter the reps.']);
    }

    public function test_adding_an_exercise_to_the_routine(): void
    {
        $this->post(route('actions.exercises.store', $this->action), [
            'exercise_id' => Exercise::factory()->create()->id,
            'target_sets' => '',
            'target_reps' => '',
        ])->assertSessionHasErrors(['target_sets' => 'Enter the sets.', 'target_reps' => 'Enter the reps.']);
    }

    public function test_editing_the_targets_of_a_routine_exercise(): void
    {
        $row = ActionExercise::factory()->for($this->action)->create();

        $this->patch(route('actions.exercises.update', [$this->action, $row]), [
            'target_sets' => '',
            'target_reps' => '',
        ])->assertSessionHasErrors(['target_sets' => 'Enter the sets.', 'target_reps' => 'Enter the reps.']);
    }
}
