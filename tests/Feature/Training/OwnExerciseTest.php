<?php

namespace Tests\Feature\Training;

use App\Actions\ArchiveAction;
use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\PerformedSet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Exercises a person adds themselves, because the catalogue has no such
 * movement: adding one straight onto a routine, correcting it, and deleting it
 * while nothing depends on it.
 *
 * Seeing them is {@see ExerciseCatalogueSearchTest}'s business. What this file
 * pins is who may write one, what counts as already there, and that history is
 * never taken away with a name.
 */
class OwnExerciseTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['timezone' => 'UTC']);
    }

    private function gymAction(User $user): Action
    {
        return Action::factory()
            ->for(Intention::factory()->for($user)->withWorkflow('gym'))
            ->anchored()
            ->create();
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return TestResponse<Response>
     */
    private function add(User $user, Action $action, array $fields = []): TestResponse
    {
        return $this->actingAs($user)->post("/actions/{$action->id}/exercises/own", [
            'name' => 'Nordic curl',
            'equipment' => 'body only',
            'target_sets' => 4,
            'target_reps' => 6,
            ...$fields,
        ]);
    }

    public function test_it_saves_the_exercise_and_its_routine_row_together(): void
    {
        $user = $this->user();
        $action = $this->gymAction($user);
        ActionExercise::factory()->create(['action_id' => $action->id, 'position' => 1]);

        $this->add($user, $action)->assertSessionHasNoErrors()->assertRedirect();

        $exercise = Exercise::query()->where('name', 'Nordic curl')->sole();

        $this->assertSame($user->id, $exercise->user_id);
        $this->assertSame('body only', $exercise->equipment);
        $this->assertNull($exercise->external_id);
        $this->assertDatabaseHas('action_exercises', [
            'action_id' => $action->id,
            'exercise_id' => $exercise->id,
            'position' => 2,
            'target_sets' => 4,
            'target_reps' => 6,
        ]);
    }

    public function test_equipment_can_be_left_out(): void
    {
        $user = $this->user();

        $this->add($user, $this->gymAction($user), ['equipment' => ''])->assertSessionHasNoErrors();

        $this->assertNull(Exercise::query()->where('name', 'Nordic curl')->sole()->equipment);
    }

    public function test_only_the_person_who_added_it_can_find_it(): void
    {
        $user = $this->user();
        $this->add($user, $this->gymAction($user))->assertSessionHasNoErrors();

        $this->actingAs($user)->getJson('/exercises?q=nordic')->assertJsonCount(1, 'exercises');
        $this->actingAs($this->user())->getJson('/exercises?q=nordic')->assertJsonCount(0, 'exercises');
    }

    /** The picker offers the one that is there, so it has to be told which. */
    public function test_one_already_in_the_catalogue_is_offered_instead_of_saved_again(): void
    {
        $user = $this->user();
        $action = $this->gymAction($user);
        $existing = Exercise::factory()->create([
            'name' => 'Nordic Curl',
            'equipment' => 'body only',
            'category' => 'strength',
        ]);

        $this->add($user, $action, ['name' => '  nordic   CURL '])
            ->assertSessionHasErrors(['name' => 'That one is already in the catalogue.'])
            ->assertInertiaFlash('existing_exercise', [
                'action_id' => $action->id,
                'id' => $existing->id,
                'name' => 'Nordic Curl',
                'category' => 'strength',
                'equipment' => 'body only',
                'is_own' => false,
            ]);

        $this->assertSame(1, Exercise::count());
        $this->assertSame(0, ActionExercise::count());
    }

    public function test_one_you_added_before_is_offered_too(): void
    {
        $user = $this->user();
        $existing = Exercise::factory()->create([
            'user_id' => $user->id,
            'name' => 'Nordic curl',
            'equipment' => null,
        ]);

        $this->add($user, $this->gymAction($user), ['equipment' => ''])
            ->assertSessionHasErrors('name')
            ->assertInertiaFlash('existing_exercise.id', $existing->id)
            ->assertInertiaFlash('existing_exercise.is_own', true);

        $this->assertSame(1, Exercise::count());
    }

    /** Two movements here are called "Bench Press". Equipment tells them apart. */
    public function test_the_same_name_with_other_equipment_is_another_exercise(): void
    {
        $user = $this->user();
        Exercise::factory()->create(['name' => 'Nordic curl', 'equipment' => 'machine']);

        $this->add($user, $this->gymAction($user))->assertSessionHasNoErrors();

        $this->assertSame(2, Exercise::where('name', 'Nordic curl')->count());
    }

    /** Refusing the second would tell one person what another has added. */
    public function test_two_people_can_each_add_the_same_one(): void
    {
        $first = $this->user();
        $second = $this->user();

        $this->add($first, $this->gymAction($first))->assertSessionHasNoErrors();
        $this->add($second, $this->gymAction($second))->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            Exercise::where('name', 'Nordic curl')->pluck('user_id')->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    #[DataProvider('refusedFields')]
    public function test_it_refuses_what_it_cannot_save_and_saves_nothing(array $fields, string $field, ?string $message): void
    {
        $user = $this->user();

        $this->add($user, $this->gymAction($user), $fields)
            ->assertSessionHasErrors($message === null ? $field : [$field => $message]);

        $this->assertSame(0, Exercise::count());
        $this->assertSame(0, ActionExercise::count());
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string|null}>
     */
    public static function refusedFields(): array
    {
        return [
            'only spaces' => [['name' => '   '], 'name', 'Give the exercise a name.'],
            'a list for a name' => [['name' => ['Nordic curl']], 'name', null],
            'a name past the limit' => [['name' => str_repeat('a', 121)], 'name', null],
            'equipment nobody lists' => [['equipment' => 'trebuchet'], 'equipment', 'Pick the equipment from the list.'],
            'a list for equipment' => [['equipment' => ['barbell']], 'equipment', null],
            'no sets' => [['target_sets' => ''], 'target_sets', 'Enter the sets.'],
            'no reps' => [['target_reps' => ''], 'target_reps', 'Enter the reps.'],
        ];
    }

    public function test_it_cannot_be_added_to_someone_elses_action(): void
    {
        $this->add($this->user(), $this->gymAction($this->user()))->assertForbidden();

        $this->assertSame(0, Exercise::count());
    }

    /** The list a person picks from has to cover what the import uses. */
    public function test_the_equipment_list_covers_the_whole_catalogue(): void
    {
        /** @var list<array{equipment: string|null}> $catalogue */
        $catalogue = json_decode(
            (string) file_get_contents(database_path('data/exercises.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $used = array_values(array_unique(array_filter(array_column($catalogue, 'equipment'))));

        $this->assertEqualsCanonicalizing($used, Exercise::EQUIPMENT);
    }

    /* ---------------------------------------------------------------- */
    /* Correcting one */
    /* ---------------------------------------------------------------- */

    private function own(User $user, string $name = 'Nordic curl', ?string $equipment = 'body only'): Exercise
    {
        return Exercise::factory()->create([
            'user_id' => $user->id,
            'name' => $name,
            'equipment' => $equipment,
        ]);
    }

    public function test_a_correction_reaches_the_sessions_already_recorded(): void
    {
        $user = $this->user();
        $exercise = $this->own($user, 'Nordik curl', 'other');
        $set = PerformedSet::factory()->create([
            'occurrence_id' => Occurrence::factory()->for($this->gymAction($user)),
            'exercise_id' => $exercise->id,
        ]);

        $this->actingAs($user)
            ->patch("/exercises/{$exercise->id}", ['name' => ' Nordic  curl ', 'equipment' => 'body only'])
            ->assertSessionHasNoErrors()
            ->assertRedirect()
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Exercise updated.']);

        $this->assertSame('Nordic curl', $set->fresh()->exercise->name);
        $this->assertSame('body only', $exercise->fresh()->equipment);
    }

    public function test_equipment_can_be_cleared(): void
    {
        $user = $this->user();
        $exercise = $this->own($user);

        $this->actingAs($user)
            ->patch("/exercises/{$exercise->id}", ['name' => 'Nordic curl', 'equipment' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($exercise->fresh()->equipment);
    }

    /** It matches itself once case is ignored, and that is not a duplicate. */
    public function test_only_the_capitals_can_be_corrected(): void
    {
        $user = $this->user();
        $exercise = $this->own($user, 'nordic curl');

        $this->actingAs($user)
            ->patch("/exercises/{$exercise->id}", ['name' => 'Nordic Curl', 'equipment' => 'body only'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nordic Curl', $exercise->fresh()->name);
    }

    public function test_it_cannot_be_renamed_onto_one_that_is_already_there(): void
    {
        $user = $this->user();
        Exercise::factory()->create(['name' => 'Leg Curl', 'equipment' => 'body only']);
        $exercise = $this->own($user);

        $this->actingAs($user)
            ->patch("/exercises/{$exercise->id}", ['name' => 'leg curl', 'equipment' => 'body only'])
            ->assertSessionHasErrors(['name' => 'That one is already in the catalogue.']);

        $this->assertSame('Nordic curl', $exercise->fresh()->name);
    }

    public function test_a_shared_exercise_can_be_neither_changed_nor_deleted(): void
    {
        $user = $this->user();
        $shared = Exercise::factory()->create(['name' => 'Leg Curl', 'user_id' => null]);

        $this->actingAs($user)
            ->patch("/exercises/{$shared->id}", ['name' => 'Mine now', 'equipment' => null])
            ->assertForbidden();
        $this->actingAs($user)->delete("/exercises/{$shared->id}")->assertForbidden();

        $this->assertSame('Leg Curl', $shared->fresh()->name);
    }

    /** A 404 and not a 403, and before the form is read: either would say the id is real. */
    public function test_someone_elses_exercise_does_not_exist(): void
    {
        $user = $this->user();
        $theirs = $this->own($this->user());

        $this->actingAs($user)
            ->patch("/exercises/{$theirs->id}", ['name' => 'Mine now', 'equipment' => null])
            ->assertNotFound();
        $this->actingAs($user)->patch("/exercises/{$theirs->id}", [])->assertNotFound();
        $this->actingAs($user)->delete("/exercises/{$theirs->id}")->assertNotFound();

        $this->assertSame('Nordic curl', $theirs->fresh()->name);
    }

    /* ---------------------------------------------------------------- */
    /* Deleting one */
    /* ---------------------------------------------------------------- */

    public function test_one_that_nothing_uses_can_be_deleted(): void
    {
        $user = $this->user();
        $exercise = $this->own($user);

        $this->actingAs($user)->delete("/exercises/{$exercise->id}")
            ->assertRedirect(route('loops.index'))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Exercise deleted.']);

        $this->assertModelMissing($exercise);
    }

    public function test_one_on_a_routine_stays(): void
    {
        $user = $this->user();
        $exercise = $this->own($user);
        ActionExercise::factory()->create([
            'action_id' => $this->gymAction($user)->id,
            'exercise_id' => $exercise->id,
        ]);

        $this->assertStays($user, $exercise);
    }

    /** Archiving an action keeps its routine, and the database would refuse the delete. */
    public function test_one_on_an_archived_actions_routine_stays(): void
    {
        $user = $this->user();
        $exercise = $this->own($user);
        $action = $this->gymAction($user);
        ActionExercise::factory()->create(['action_id' => $action->id, 'exercise_id' => $exercise->id]);
        app(ArchiveAction::class)->handle($action);

        $this->assertStays($user, $exercise);
    }

    public function test_one_with_a_recorded_set_stays(): void
    {
        $user = $this->user();
        $exercise = $this->own($user);
        PerformedSet::factory()->create([
            'occurrence_id' => Occurrence::factory()->for($this->gymAction($user)),
            'exercise_id' => $exercise->id,
        ]);

        $this->assertStays($user, $exercise);
        $this->assertSame(1, PerformedSet::count());
    }

    private function assertStays(User $user, Exercise $exercise): void
    {
        $this->actingAs($user)
            ->from("/exercises/{$exercise->id}/progression")
            ->delete("/exercises/{$exercise->id}")
            ->assertRedirect("/exercises/{$exercise->id}/progression")
            ->assertInertiaFlash('toast', [
                'type' => 'error',
                'message' => 'It was not deleted: a routine uses it or a session has sets on it.',
            ]);

        $this->assertModelExists($exercise);
    }
}
