<?php

namespace Tests\Unit\Export;

use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Exercise;
use App\Models\Intention;
use App\Models\Note;
use App\Models\Occurrence;
use App\Models\PerformedSet;
use App\Models\Strategy;
use App\Models\Summary;
use App\Models\User;
use App\Services\Export\RecordExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecordExportTest extends TestCase
{
    use RefreshDatabase;

    /** Where the record keeps a time. */
    private const EVERY_TIME = [
        'exported_at',
        'loops.0.created_at',
        'loops.0.strategies.0.review_at',
        'loops.0.strategies.0.created_at',
        'loops.0.actions.0.series_started_at',
        'loops.0.actions.0.occurrences.0.scheduled_for',
        'loops.0.actions.0.occurrences.0.fired_at',
        'loops.0.actions.0.occurrences.0.outcome.logged_at',
        'loops.0.actions.0.occurrences.0.sets.0.recorded_at',
        'loops.0.notes.0.noted_at',
        'loops.0.reflections.0.window_start',
        'loops.0.reflections.0.window_end',
        'loops.0.reflections.0.created_at',
    ];

    public function test_it_carries_a_failure_reason_out_byte_for_byte(): void
    {
        // Leading and trailing whitespace on purpose: the app stores what the
        // user wrote, and the export is not allowed to tidy it.
        $reason = '  the cue never fired, and I did not notice until bedtime  ';

        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create(['status' => Action::STATUS_ACTIVE]);
        $occurrence = $action->occurrences()->create(['scheduled_for' => now()->subDay()]);
        $occurrence->log()->create([
            'user_id' => $user->id,
            'action_id' => $action->id,
            'outcome' => 'failed',
            'reason' => $reason,
            'logged_at' => now()->subDay(),
        ]);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame(
            $reason,
            $record['loops'][0]['actions'][0]['occurrences'][0]['outcome']['reason'],
        );
    }

    public function test_it_carries_the_chain_and_every_strategy_version(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create([
            'cue' => 'the kettle clicks off',
            'craving' => 'something to do with my hands',
            'response' => 'ten press-ups',
            'reward' => 'the coffee tastes earned',
        ]);
        Strategy::factory()->for($loop, 'intention')->create([
            'version' => 1,
            'verdict' => 'abandoned',
            'verdict_note' => 'the kettle is not a reliable cue on weekends',
        ]);
        Strategy::factory()->for($loop, 'intention')->create(['version' => 2, 'verdict' => null]);

        $record = app(RecordExport::class)->forUser($user);
        $loopRecord = $record['loops'][0];

        $this->assertSame('the kettle clicks off', $loopRecord['chain']['cue']);
        $this->assertSame('the coffee tastes earned', $loopRecord['chain']['reward']);
        $this->assertCount(2, $loopRecord['strategies']);
        $this->assertSame(1, $loopRecord['strategies'][0]['version']);
        $this->assertSame('abandoned', $loopRecord['strategies'][0]['verdict']);
        $this->assertSame(
            'the kettle is not a reliable cue on weekends',
            $loopRecord['strategies'][0]['verdict_note'],
        );
    }

    /**
     * A new experiment gets its own copy of the action, often under the same
     * title, so without the version nobody can tell whose results are whose.
     */
    public function test_each_action_says_which_experiment_it_belonged_to(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        foreach ([1 => Action::STATUS_ARCHIVED, 2 => Action::STATUS_ACTIVE] as $version => $status) {
            $strategy = Strategy::factory()->for($loop, 'intention')->create(['version' => $version]);
            Action::factory()->for($loop, 'intention')->for($strategy)->create([
                'title' => 'ten press-ups',
                'status' => $status,
            ]);
        }

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame([1, 2], array_column($record['loops'][0]['actions'], 'strategy_version'));
        $this->assertSame(['archived', 'active'], array_column($record['loops'][0]['actions'], 'status'));
    }

    public function test_it_carries_notes_and_reflections(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        Note::factory()->for($loop, 'intention')->create([
            'body' => 'easier on days I sleep badly, which I did not expect',
            'noted_at' => now()->subDays(2),
        ]);
        $loop->summaries()->create([
            'user_id' => $user->id,
            'scope' => Summary::SCOPE_INTENTION,
            'content' => 'three weeks in, the cue is the problem and not the response',
            'events_count' => 12,
        ]);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame(
            'easier on days I sleep badly, which I did not expect',
            $record['loops'][0]['notes'][0]['body'],
        );
        $this->assertSame(
            'three weeks in, the cue is the problem and not the response',
            $record['loops'][0]['reflections'][0]['content'],
        );
    }

    public function test_it_carries_notes_in_chronological_order(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        // Created in reverse order on purpose: the export orders by
        // `noted_at`, never by insertion order.
        Note::factory()->for($loop, 'intention')->create([
            'body' => 'noted more recently',
            'noted_at' => now()->subDay(),
        ]);
        Note::factory()->for($loop, 'intention')->create([
            'body' => 'noted first',
            'noted_at' => now()->subWeek(),
        ]);

        $record = app(RecordExport::class)->forUser($user);
        $notes = $record['loops'][0]['notes'];

        $this->assertSame('noted first', $notes[0]['body']);
        $this->assertSame('noted more recently', $notes[1]['body']);
    }

    public function test_it_carries_reflections_in_chronological_order(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        // Factory (not the relation) so `created_at` can be forced apart —
        // Summary does not fillable-expose it for mass assignment.
        Summary::factory()->for($loop, 'intention')->create([
            'user_id' => $user->id,
            'content' => 'summary written second',
            'created_at' => now(),
        ]);
        Summary::factory()->for($loop, 'intention')->create([
            'user_id' => $user->id,
            'content' => 'summary written first',
            'created_at' => now()->subWeek(),
        ]);

        $record = app(RecordExport::class)->forUser($user);
        $reflections = $record['loops'][0]['reflections'];

        $this->assertSame('summary written first', $reflections[0]['content']);
        $this->assertSame('summary written second', $reflections[1]['content']);
    }

    public function test_it_carries_the_outcome_context_out_byte_for_byte(): void
    {
        // Leading and trailing whitespace on purpose, same as the reason
        // field: `context` is the primary, free-text record of what
        // happened, and it is not allowed to be tidied either.
        $context = '  pressed snooze twice before giving up entirely  ';

        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create(['status' => Action::STATUS_ACTIVE]);
        $occurrence = $action->occurrences()->create(['scheduled_for' => now()->subDay()]);
        $occurrence->log()->create([
            'user_id' => $user->id,
            'action_id' => $action->id,
            'outcome' => 'failed',
            'reason' => 'overslept',
            'context' => $context,
            'context_fields' => ['mood' => 'tired'],
            'logged_at' => now()->subDay(),
        ]);

        $record = app(RecordExport::class)->forUser($user);
        $outcome = $record['loops'][0]['actions'][0]['occurrences'][0]['outcome'];

        $this->assertSame($context, $outcome['context']);
        $this->assertSame(['mood' => 'tired'], $outcome['context_fields']);
    }

    public function test_another_users_record_never_appears(): void
    {
        $mine = User::factory()->create();
        $theirs = User::factory()->create();
        Intention::factory()->for($mine)->create(['title' => 'mine']);
        Intention::factory()->for($theirs)->create(['title' => 'theirs']);

        $record = app(RecordExport::class)->forUser($mine);

        $this->assertCount(1, $record['loops']);
        $this->assertSame('mine', $record['loops'][0]['title']);
    }

    public function test_it_carries_an_anchored_actions_own_words(): void
    {
        // Cue-anchored actions carry a user-authored `anchor` and a
        // `schedule_kind` of `anchored` in `metadata`, not `recurrence` —
        // dropping metadata drops the anchor's own words entirely.
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        Action::factory()->for($loop, 'intention')->anchored()->create([
            'metadata' => ['schedule_kind' => 'anchored', 'anchor' => 'after I close the laptop'],
        ]);

        $record = app(RecordExport::class)->forUser($user);
        $action = $record['loops'][0]['actions'][0];

        $this->assertSame('anchored', $action['schedule_kind']);
        $this->assertSame('after I close the laptop', $action['anchor']);
        $this->assertNull($action['recurrence']);
    }

    public function test_a_clock_scheduled_action_carries_no_anchor(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
        ]);

        $record = app(RecordExport::class)->forUser($user);
        $action = $record['loops'][0]['actions'][0];

        $this->assertSame('clock', $action['schedule_kind']);
        $this->assertNull($action['anchor']);
    }

    /**
     * Half past seven in the morning in Brisbane is still the evening before in
     * UTC, so a record written in UTC puts the breakfast on the wrong day.
     *
     * Every time is listed rather than one, because each is copied out on its
     * own line and any of them could be missed.
     */
    public function test_every_time_is_on_the_users_own_clock(): void
    {
        $this->travelTo('2026-12-31T21:30:00+00:00');
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $this->recordWithEveryTime($user);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame(
            array_fill_keys(self::EVERY_TIME, '2027-01-01T07:30:00+10:00'),
            $this->timesIn($record),
        );
    }

    /** The offset belongs to the day it names, not to the day of the export. */
    public function test_a_time_keeps_the_offset_its_own_day_had(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Melbourne']);
        $loop = Intention::factory()->for($user)->create();
        foreach (['2026-07-01T21:30:00+00:00', '2026-12-31T21:30:00+00:00'] as $moment) {
            Note::factory()->for($loop, 'intention')->create(['noted_at' => $moment]);
        }

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame(
            ['2026-07-02T07:30:00+10:00', '2027-01-01T08:30:00+11:00'],
            array_column($record['loops'][0]['notes'], 'noted_at'),
        );
    }

    public function test_without_a_timezone_every_time_is_in_the_apps_own(): void
    {
        $this->travelTo('2026-12-31T21:30:00+00:00');
        $user = User::factory()->create(['timezone' => null]);
        $this->recordWithEveryTime($user);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame(
            array_fill_keys(self::EVERY_TIME, '2026-12-31T21:30:00+00:00'),
            $this->timesIn($record),
        );
    }

    public function test_it_carries_a_gym_loops_routine_in_order(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create(['workflow' => 'gym']);
        $action = Action::factory()->for($loop, 'intention')->create();
        // Saved out of order on purpose: the routine's order is `position`.
        ActionExercise::factory()->for($action)->for($this->exercise('Nordic curl', null, $user))
            ->create(['position' => 2, 'target_sets' => 4, 'target_reps' => 6]);
        ActionExercise::factory()->for($action)->for($this->exercise('Barbell Squat', 'barbell'))
            ->create(['position' => 1, 'target_sets' => 5, 'target_reps' => 10]);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame('gym', $record['loops'][0]['workflow']);
        $this->assertSame([
            ['exercise' => 'Barbell Squat', 'equipment' => 'barbell', 'target_sets' => 5, 'target_reps' => 10],
            ['exercise' => 'Nordic curl', 'equipment' => null, 'target_sets' => 4, 'target_reps' => 6],
        ], $record['loops'][0]['actions'][0]['routine']);
    }

    /**
     * Two exercises done turn about come out turn about. A missing weight stays
     * missing: zero is a weight, and a reader cannot tell the two apart.
     */
    public function test_it_carries_every_set_in_the_order_it_was_recorded(): void
    {
        $this->travelTo('2026-12-31T21:30:00+00:00');
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $occurrence = $this->occasionFor($user);
        $squat = $this->exercise('Barbell Squat', 'barbell');
        $curl = $this->exercise('Nordic curl', null, $user);
        $this->recordSet($occurrence, $squat, 1, 10, 62.5);
        $this->recordSet($occurrence, $curl, 1, 6, null);
        $this->recordSet($occurrence, $squat, 2, 8, 60);

        $record = app(RecordExport::class)->forUser($user);

        $at = '2027-01-01T07:30:00+10:00';
        $this->assertSame([
            ['exercise' => 'Barbell Squat', 'equipment' => 'barbell', 'set_number' => 1, 'reps' => 10, 'weight_kg' => 62.5, 'recorded_at' => $at],
            ['exercise' => 'Nordic curl', 'equipment' => null, 'set_number' => 1, 'reps' => 6, 'weight_kg' => null, 'recorded_at' => $at],
            ['exercise' => 'Barbell Squat', 'equipment' => 'barbell', 'set_number' => 2, 'reps' => 8, 'weight_kg' => 60.0, 'recorded_at' => $at],
        ], $record['loops'][0]['actions'][0]['occurrences'][0]['sets']);
    }

    /** Sets are ticked off before anyone says how it went, and some never do. */
    public function test_it_carries_the_sets_of_an_occasion_nobody_logged(): void
    {
        $user = User::factory()->create();
        $this->recordSet($this->occasionFor($user), $this->exercise('Barbell Squat', 'barbell'), 1, 10, 60);

        $record = app(RecordExport::class)->forUser($user);
        $occurrence = $record['loops'][0]['actions'][0]['occurrences'][0];

        $this->assertNull($occurrence['outcome']);
        $this->assertSame([10], array_column($occurrence['sets'], 'reps'));
    }

    /** What was lifted stays in the record after the routine moves on. */
    public function test_it_carries_sets_of_an_exercise_no_longer_on_the_routine(): void
    {
        $user = User::factory()->create();
        $occurrence = $this->occasionFor($user);
        $this->recordSet($occurrence, $this->exercise('Barbell Squat', 'barbell'), 1, 10, 60);
        $occurrence->action->update(['status' => Action::STATUS_ARCHIVED]);

        $record = app(RecordExport::class)->forUser($user);
        $action = $record['loops'][0]['actions'][0];

        $this->assertSame([], $action['routine']);
        $this->assertSame(['Barbell Squat'], array_column($action['occurrences'][0]['sets'], 'exercise'));
    }

    /** The catalogue is shared, so the same exercise carries other people's sets. */
    public function test_another_persons_sets_on_the_same_exercise_never_appear(): void
    {
        $squat = $this->exercise('Barbell Squat', 'barbell');
        $mine = User::factory()->create();
        $this->recordSet($this->occasionFor($mine), $squat, 1, 10, 60);
        $this->recordSet($this->occasionFor(User::factory()->create()), $squat, 1, 3, 140);

        $record = app(RecordExport::class)->forUser($mine);

        $this->assertSame([10], array_column($record['loops'][0]['actions'][0]['occurrences'][0]['sets'], 'reps'));
    }

    public function test_a_loop_outside_the_gym_has_an_empty_routine_and_no_sets(): void
    {
        $user = User::factory()->create();
        $this->occasionFor($user);

        $record = app(RecordExport::class)->forUser($user);

        $this->assertNull($record['loops'][0]['workflow']);
        $this->assertSame([], $record['loops'][0]['actions'][0]['routine']);
        $this->assertSame([], $record['loops'][0]['actions'][0]['occurrences'][0]['sets']);
    }

    public function test_a_long_training_history_costs_no_more_queries_than_a_short_one(): void
    {
        $short = User::factory()->create();
        $this->trainingHistory($short, 1);
        $long = User::factory()->create();
        $this->trainingHistory($long, 4);

        $this->assertSame($this->queriesToExport($short), $this->queriesToExport($long));
    }

    public function test_an_empty_account_produces_a_valid_document(): void
    {
        $user = User::factory()->create();

        $record = app(RecordExport::class)->forUser($user);

        $this->assertSame([], $record['loops']);
        $this->assertSame($user->email, $record['user']['email']);
        $this->assertNotEmpty($record['exported_at']);
    }

    private function exercise(string $name, ?string $equipment, ?User $owner = null): Exercise
    {
        return Exercise::factory()->create([
            'name' => $name,
            'equipment' => $equipment,
            'user_id' => $owner?->id,
        ]);
    }

    /** One occasion of one action, and no others. */
    private function occasionFor(User $user): Occurrence
    {
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create();
        $action->occurrences()->delete();

        return $action->occurrences()->create(['scheduled_for' => now()->subHour()]);
    }

    private function recordSet(Occurrence $occurrence, Exercise $exercise, int $number, int $reps, ?float $weight): void
    {
        PerformedSet::factory()->for($occurrence)->for($exercise)->create([
            'set_number' => $number,
            'reps' => $reps,
            'weight' => $weight,
        ]);
    }

    /** That many occasions, each with that many exercises on the routine and done. */
    private function trainingHistory(User $user, int $size): void
    {
        foreach (range(1, $size) as $ignored) {
            $occurrence = $this->occasionFor($user);
            foreach (range(1, $size) as $position) {
                $exercise = $this->exercise("Movement {$position}", 'barbell');
                ActionExercise::factory()->for($occurrence->action)->for($exercise)->create(['position' => $position]);
                $this->recordSet($occurrence, $exercise, 1, 10, 60);
            }
        }
    }

    private function queriesToExport(User $user): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(RecordExport::class)->forUser($user);
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /** One of everything that carries a time, all of them now. */
    private function recordWithEveryTime(User $user): void
    {
        $loop = Intention::factory()->for($user)->create();
        $strategy = Strategy::factory()->for($loop, 'intention')->create(['review_at' => now()]);
        $action = Action::factory()->for($loop, 'intention')->create([
            'strategy_id' => $strategy->id,
            'series_started_at' => now(),
        ]);
        $action->occurrences()->delete();
        $occurrence = $action->occurrences()->create(['scheduled_for' => now(), 'fired_at' => now()]);
        $occurrence->log()->create([
            'user_id' => $user->id,
            'action_id' => $action->id,
            'outcome' => 'completed',
            'logged_at' => now(),
        ]);
        PerformedSet::factory()->for($occurrence)->create();
        Note::factory()->for($loop, 'intention')->create(['noted_at' => now()]);
        $loop->summaries()->create([
            'user_id' => $user->id,
            'scope' => Summary::SCOPE_INTENTION,
            'content' => 'the mornings hold',
            'window_start' => now(),
            'window_end' => now(),
            'events_count' => 1,
        ]);
    }

    /**
     * Every value in the record that is a time, by where it sits.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, string>
     */
    private function timesIn(array $record): array
    {
        return array_filter(
            Arr::dot($record),
            fn (mixed $value): bool => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T/', $value) === 1,
        );
    }
}
