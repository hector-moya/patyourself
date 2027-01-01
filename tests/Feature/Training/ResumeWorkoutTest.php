<?php

namespace Tests\Feature\Training;

use App\Actions\Training\RecordSet;
use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Opening a workout lands on the lift, not on a list of lifts: the first
 * exercise on the routine that still has sets left. With none left, or no
 * routine at all, it lands on the session, which is where the outcome is.
 */
class ResumeWorkoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Action $action;

    private Occurrence $occurrence;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-09-07 19:00:00');

        $this->user = User::factory()->create(['timezone' => 'UTC']);
        $this->action = Action::factory()
            ->for(Intention::factory()->for($this->user)->withWorkflow('gym'))
            ->anchored()
            ->create();
        $this->occurrence = Occurrence::factory()->create([
            'action_id' => $this->action->id,
            'scheduled_for' => now(),
        ]);
    }

    private function onRoutine(int $position, int $sets): Exercise
    {
        $exercise = Exercise::factory()->create();

        ActionExercise::factory()->create([
            'action_id' => $this->action->id,
            'exercise_id' => $exercise->id,
            'position' => $position,
            'target_sets' => $sets,
        ]);

        return $exercise;
    }

    private function recordSets(Exercise $exercise, int $count): void
    {
        for ($set = 0; $set < $count; $set++) {
            app(RecordSet::class)->handle($this->occurrence, $exercise, 8, 60.0);
        }
    }

    public function test_it_opens_the_first_exercise_with_sets_left_in_routine_order(): void
    {
        $third = $this->onRoutine(3, 3);
        $first = $this->onRoutine(1, 2);
        $second = $this->onRoutine(2, 3);
        $this->actingAs($this->user);

        $this->get(route('training.session.resume', $this->occurrence))
            ->assertRedirect(route('training.exercise.show', [$this->occurrence, $first]));

        $this->recordSets($first, 3);
        $this->recordSets($second, 2);

        $this->get(route('training.session.resume', $this->occurrence))
            ->assertRedirect(route('training.exercise.show', [$this->occurrence, $second]));

        $this->recordSets($second, 1);

        $this->get(route('training.session.resume', $this->occurrence))
            ->assertRedirect(route('training.exercise.show', [$this->occurrence, $third]));
    }

    public function test_it_opens_the_session_when_nothing_is_left_or_there_is_no_routine(): void
    {
        $this->actingAs($this->user);

        $this->get(route('training.session.resume', $this->occurrence))
            ->assertRedirect(route('training.session.show', $this->occurrence));

        $this->recordSets($this->onRoutine(1, 1), 1);

        $this->get(route('training.session.resume', $this->occurrence))
            ->assertRedirect(route('training.session.show', $this->occurrence));
    }

    /** The first press also has to hand the new occasion's id to the card. */
    public function test_beginning_to_record_lands_on_the_first_exercise_and_still_names_the_occasion(): void
    {
        $this->occurrence->delete();
        $exercise = $this->onRoutine(1, 3);

        $response = $this->actingAs($this->user)->post(route('training.session.materialise', $this->action));

        $occurrence = Occurrence::sole();
        $response->assertRedirect(route('training.exercise.show', [$occurrence, $exercise]));
        $response->assertSessionHas('occurrence_id', $occurrence->id);
    }

    public function test_someone_elses_workout_cannot_be_opened(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('training.session.resume', $this->occurrence))
            ->assertForbidden();
    }

    /** What the exercise screen needs to say where you are and what comes next. */
    public function test_the_exercise_screen_carries_the_workout_around_it(): void
    {
        $first = $this->onRoutine(1, 3);
        $second = $this->onRoutine(2, 4);
        $this->recordSets($first, 2);

        $this->actingAs($this->user)
            ->get(route('training.exercise.show', [$this->occurrence, $first]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('action_title', $this->action->title)
                ->where('is_logged', false)
                ->has('routine', 2)
                ->where('routine.0', ['id' => $first->id, 'name' => $first->name, 'target_sets' => 3, 'performed_count' => 2])
                ->where('routine.1.id', $second->id)
                ->where('routine.1.performed_count', 0)
                ->where('performed_sets.0.id', $this->occurrence->performedSets()->orderBy('set_number')->value('id'))
            );
    }

    public function test_today_and_catch_up_say_whether_recording_has_started(): void
    {
        $exercise = $this->onRoutine(1, 3);
        $this->actingAs($this->user);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('occasions.0.recording_started', false));

        $this->recordSets($exercise, 1);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('occasions.0.recording_started', true));

        $this->travelTo('2026-09-09 19:00:00');

        $this->get('/catch-up')->assertInertia(fn (Assert $page) => $page
            ->where('occurrences.0.recording_started', true));
    }
}
