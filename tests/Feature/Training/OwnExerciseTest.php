<?php

namespace Tests\Feature\Training;

use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Exercise;
use App\Models\Intention;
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
}
