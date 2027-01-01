<?php

namespace Tests\Feature\Training;

use App\Actions\Training\RecordSet;
use App\Models\Action;
use App\Models\ActionLog;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\PerformedSet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Putting a mistyped set right, and taking one out that never happened.
 *
 * Both are corrections to the record, so neither may touch the verdict: an
 * occasion has one outcome and only a person's press gives it one.
 */
class CorrectSetTest extends TestCase
{
    use RefreshDatabase;

    private function occurrenceFor(User $user): Occurrence
    {
        return Occurrence::factory()->create([
            'action_id' => Action::factory()
                ->for(Intention::factory()->for($user)->withWorkflow('gym'))
                ->anchored()
                ->create()->id,
        ]);
    }

    /** @return array{0: User, 1: Occurrence, 2: Exercise, 3: PerformedSet} */
    private function recordedSet(): array
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $occurrence = $this->occurrenceFor($user);
        $exercise = Exercise::factory()->create();

        return [$user, $occurrence, $exercise, app(RecordSet::class)->handle($occurrence, $exercise, 8, 60.0)];
    }

    public function test_it_changes_the_numbers_and_keeps_the_sets_place(): void
    {
        [$user, $occurrence, , $set] = $this->recordedSet();

        $this->actingAs($user)
            ->from('/dashboard')
            ->patch(route('occurrences.sets.update', [$occurrence, $set]), ['reps' => 9, 'weight' => 62.5])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/dashboard');

        $set->refresh();
        $this->assertSame(9, $set->reps);
        $this->assertSame('62.50', $set->weight);
        $this->assertSame(1, $set->set_number);
        $this->assertSame(0, ActionLog::count());
    }

    public function test_clearing_the_weight_makes_it_body_weight_not_zero(): void
    {
        [$user, $occurrence, , $set] = $this->recordedSet();

        $this->actingAs($user)
            ->patch(route('occurrences.sets.update', [$occurrence, $set]), ['reps' => 8, 'weight' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull($set->refresh()->weight);
    }

    public function test_a_change_without_reps_is_refused_and_leaves_the_set_alone(): void
    {
        [$user, $occurrence, , $set] = $this->recordedSet();

        $this->actingAs($user)
            ->patch(route('occurrences.sets.update', [$occurrence, $set]), ['weight' => 70])
            ->assertSessionHasErrors(['reps' => 'Enter the reps.']);

        $this->assertSame('60.00', $set->refresh()->weight);
    }

    /** The column holds 9999.99; past that MySQL refuses the row outright. */
    public function test_numbers_the_columns_cannot_hold_are_refused_on_both_writes(): void
    {
        [$user, $occurrence, $exercise, $set] = $this->recordedSet();
        $this->actingAs($user);

        $this->patch(route('occurrences.sets.update', [$occurrence, $set]), ['reps' => 8, 'weight' => 10000])
            ->assertSessionHasErrors('weight');
        $this->post(route('occurrences.sets.store', $occurrence), ['exercise_id' => $exercise->id, 'reps' => 10000, 'weight' => 10000])
            ->assertSessionHasErrors(['reps', 'weight']);

        $this->assertSame(1, PerformedSet::count());
    }

    /** The sets after it close the gap, so the record and its export read 1, 2, 3. */
    public function test_removing_a_set_renumbers_the_ones_after_it_for_that_exercise_only(): void
    {
        [$user, $occurrence, $exercise, $first] = $this->recordedSet();
        $record = app(RecordSet::class);
        $second = $record->handle($occurrence, $exercise, 7, 60.0);
        $third = $record->handle($occurrence, $exercise, 6, 60.0);
        $other = Exercise::factory()->create();
        $record->handle($occurrence, $other, 10, 20.0);
        $otherSecond = $record->handle($occurrence, $other, 10, 20.0);

        $this->actingAs($user)
            ->from('/dashboard')
            ->delete(route('occurrences.sets.destroy', [$occurrence, $first]))
            ->assertRedirect('/dashboard');

        $this->assertModelMissing($first);
        $this->assertSame(1, $second->refresh()->set_number);
        $this->assertSame(2, $third->refresh()->set_number);
        $this->assertSame(2, $otherSecond->refresh()->set_number);
        $this->assertSame(3, $record->handle($occurrence, $exercise, 5, 60.0)->set_number);
    }

    public function test_someone_elses_set_cannot_be_changed_or_removed(): void
    {
        [, $occurrence, , $set] = $this->recordedSet();
        $this->actingAs(User::factory()->create());

        $this->patch(route('occurrences.sets.update', [$occurrence, $set]), ['reps' => 1])->assertForbidden();
        $this->delete(route('occurrences.sets.destroy', [$occurrence, $set]))->assertForbidden();

        $this->assertSame(8, $set->refresh()->reps);
    }

    /** Owning one occasion says nothing about a set that belongs to another. */
    public function test_a_set_is_only_reachable_through_its_own_occasion(): void
    {
        [, , , $strangersSet] = $this->recordedSet();
        $user = User::factory()->create();
        $mine = $this->occurrenceFor($user);
        $this->actingAs($user);

        $this->patch(route('occurrences.sets.update', [$mine, $strangersSet]), ['reps' => 1])->assertNotFound();
        $this->delete(route('occurrences.sets.destroy', [$mine, $strangersSet]))->assertNotFound();

        $this->assertModelExists($strangersSet);
    }

    public function test_guests_are_redirected(): void
    {
        [, $occurrence, , $set] = $this->recordedSet();

        $this->patch(route('occurrences.sets.update', [$occurrence, $set]), ['reps' => 1])->assertRedirect(route('login'));
        $this->delete(route('occurrences.sets.destroy', [$occurrence, $set]))->assertRedirect(route('login'));
    }
}
