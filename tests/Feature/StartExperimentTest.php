<?php

namespace Tests\Feature;

use App\Actions\StartExperiment;
use App\Models\Action;
use App\Models\ActionExercise;
use App\Models\Intention;
use App\Models\Strategy;
use App\Services\Authoring\AuthoredAction;
use App\Services\Authoring\AuthoredStrategy;
use App\Services\Strategy\StrategyTransitionException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StartExperimentTest extends TestCase
{
    use RefreshDatabase;

    private function activeStrategy(string $point = Strategy::POINT_RESPONSE): Strategy
    {
        $intention = Intention::factory()->create();

        return Strategy::factory()->initial()->for($intention)->create([
            'intervention_point' => $point,
            'approach' => 'Walk for 15 minutes after coffee.',
        ]);
    }

    public function test_restrategize_on_failure_creates_new_version_and_keeps_history(): void
    {
        $current = $this->activeStrategy(Strategy::POINT_RESPONSE);

        $next = app(StartExperiment::class)->handle(
            $current,
            new AuthoredStrategy(Strategy::POINT_CUE, 'Lay shoes out the night before.', 'Because it should help.'),
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'Too tired to walk after work',
        );

        // New active version supersedes the old one.
        $this->assertSame(2, $next->version);
        $this->assertSame(Strategy::STATUS_ACTIVE, $next->status);
        $this->assertSame(Strategy::POINT_CUE, $next->intervention_point);
        $this->assertSame(Strategy::REASON_RESTRATEGIZED_ON_FAILURE, $next->change_reason);
        $this->assertSame($current->id, $next->parent_strategy_id);

        // The intervention point moved earlier up the chain; recorded for the UI.
        $this->assertSame(Strategy::POINT_RESPONSE, $next->metadata['previous_point']);
        $this->assertSame('earlier', $next->metadata['direction']);

        // History is not rewritten in place: the old version is superseded and
        // keeps the user-stated reason, with its original approach intact.
        $current->refresh();
        $this->assertSame(Strategy::STATUS_SUPERSEDED, $current->status);
        $this->assertSame('Too tired to walk after work', $current->superseded_reason);
        $this->assertSame('Walk for 15 minutes after coffee.', $current->approach);

        // Exactly one active version remains for the intention.
        $this->assertSame(2, $current->intention->strategies()->count());
        $this->assertSame(1, $current->intention->strategies()->where('status', Strategy::STATUS_ACTIVE)->count());
    }

    public function test_stack_on_success_creates_harder_next_version(): void
    {
        $current = $this->activeStrategy(Strategy::POINT_RESPONSE);

        $next = app(StartExperiment::class)->handle(
            $current,
            new AuthoredStrategy(Strategy::POINT_RESPONSE, 'Walk for 25 minutes after coffee.', 'Because it should help.'),
            Strategy::REASON_STACKED_ON_SUCCESS,
        );

        $this->assertSame(2, $next->version);
        $this->assertSame(Strategy::STATUS_ACTIVE, $next->status);
        $this->assertSame(Strategy::REASON_STACKED_ON_SUCCESS, $next->change_reason);
        $this->assertSame($current->id, $next->parent_strategy_id);
        $this->assertSame('same', $next->metadata['direction']);

        $current->refresh();
        $this->assertSame(Strategy::STATUS_SUPERSEDED, $current->status);
        // Success carries no failure reason.
        $this->assertNull($current->superseded_reason);
    }

    public function test_accepts_a_preauthored_strategy(): void
    {
        $current = $this->activeStrategy(Strategy::POINT_RESPONSE);

        $next = app(StartExperiment::class)->handle(
            $current,
            new AuthoredStrategy(Strategy::POINT_CRAVING, 'Pre-commit with a friend.', 'Accountability.'),
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'reason',
        );

        $this->assertSame(Strategy::POINT_CRAVING, $next->intervention_point);
    }

    public function test_only_an_active_strategy_can_transition(): void
    {
        $current = $this->activeStrategy();
        $current->update(['status' => Strategy::STATUS_SUPERSEDED]);

        $this->expectException(StrategyTransitionException::class);

        try {
            app(StartExperiment::class)->handle(
                $current,
                new AuthoredStrategy(Strategy::POINT_CUE, 'x', null),
                Strategy::REASON_STACKED_ON_SUCCESS,
            );
        } finally {
            // No new version was written.
            $this->assertSame(1, $current->intention->strategies()->count());
        }
    }

    public function test_revision_archives_the_old_action_and_inherits_the_cadence(): void
    {
        $current = $this->activeStrategy(Strategy::POINT_RESPONSE);
        $oldAction = Action::factory()->for($current->intention)->create([
            'strategy_id' => $current->id,
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => now()->addDay(),
            'metadata' => ['schedule_kind' => 'clock'],
        ]);

        $next = app(StartExperiment::class)->handle(
            $current,
            new AuthoredStrategy(Strategy::POINT_CUE, 'Lay shoes out the night before.', 'Because it should help.'),
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'Too tired after work',
        );

        $oldAction->refresh();
        $this->assertSame(Action::STATUS_ARCHIVED, $oldAction->status);

        $newAction = $current->intention->actions()
            ->where('status', Action::STATUS_ACTIVE)->first();
        $this->assertNotNull($newAction);
        $this->assertSame($next->id, $newAction->strategy_id);
        $this->assertSame('daily', $newAction->recurrence); // inherited
        $this->assertStringContainsString('Lay shoes', $newAction->title); // from the new approach

        // One active Action per active Strategy.
        $this->assertSame(1, $current->intention->actions()
            ->where('status', Action::STATUS_ACTIVE)->count());
    }

    public function test_revision_uses_a_reproposed_schedule_when_given(): void
    {
        $current = $this->activeStrategy(Strategy::POINT_RESPONSE);
        Action::factory()->for($current->intention)->create([
            'strategy_id' => $current->id,
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
        ]);

        $next = new AuthoredStrategy(Strategy::POINT_CUE, 'Walk in the morning instead.', 'Mornings have more energy.');
        $revisedAction = new AuthoredAction(
            title: 'Morning walk',
            description: null,
            kind: 'clock',
            time: '06:30',
            recurrence: 'weekdays',
            anchor: null,
        );

        app(StartExperiment::class)->handle(
            $current,
            $next,
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'No energy in the evening',
            revisedAction: $revisedAction,
        );

        $newAction = $current->intention->actions()
            ->where('status', Action::STATUS_ACTIVE)->first();
        $this->assertSame('weekdays', $newAction->recurrence); // re-proposed, not inherited
        $this->assertSame('Morning walk', $newAction->title);
    }

    public function test_it_requires_a_pre_authored_revision(): void
    {
        $intention = Intention::factory()->create();
        $current = Strategy::factory()->for($intention)->create([
            'status' => Strategy::STATUS_ACTIVE,
            'intervention_point' => Strategy::POINT_RESPONSE,
        ]);

        $next = new AuthoredStrategy(
            interventionPoint: Strategy::POINT_CUE,
            approach: 'put the fork down between bites',
            rationale: 'the gap has to exist before the fullness signal lands',
            promptVersion: 'test@1',
        );

        $revised = app(StartExperiment::class)->handle(
            $current,
            $next,
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'ate on autopilot',
        );

        $this->assertSame(2, $revised->version);
        $this->assertSame(Strategy::POINT_CUE, $revised->intervention_point);
        $this->assertSame('earlier', $revised->metadata['direction']);
        $this->assertSame(Strategy::STATUS_SUPERSEDED, $current->fresh()->status);
        $this->assertSame('ate on autopilot', $current->fresh()->superseded_reason);
    }

    public function test_it_sets_a_review_date_when_given_a_run_length(): void
    {
        CarbonImmutable::setTestNow('2026-09-01 12:00:00');

        $intention = Intention::factory()->create();
        $current = Strategy::factory()->for($intention)->create([
            'status' => Strategy::STATUS_ACTIVE,
            'intervention_point' => Strategy::POINT_RESPONSE,
        ]);

        $next = new AuthoredStrategy(
            interventionPoint: Strategy::POINT_CUE,
            approach: 'put the fork down between bites',
            rationale: 'the gap has to exist before the fullness signal lands',
            promptVersion: 'mcp@1',
        );

        $experiment = app(StartExperiment::class)->handle(
            $current,
            $next,
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            supersededReason: 'ate on autopilot',
            reviewAfterDays: 21,
        );

        $this->assertSame(2, $experiment->version);
        $this->assertSame('2026-09-22', $experiment->review_at->toDateString());
        $this->assertSame(21, $experiment->plannedDays());
        $this->assertNull($experiment->verdict);
        $this->assertSame(Strategy::STATUS_SUPERSEDED, $current->fresh()->status);
        $this->assertSame('ate on autopilot', $current->fresh()->superseded_reason);
    }

    public function test_an_experiment_without_a_run_length_is_open_ended(): void
    {
        $intention = Intention::factory()->create();
        $current = Strategy::factory()->for($intention)->create(['status' => Strategy::STATUS_ACTIVE]);

        $next = new AuthoredStrategy(
            interventionPoint: Strategy::POINT_REWARD,
            approach: 'log the meal before leaving the table',
            rationale: null,
            promptVersion: 'mcp@1',
        );

        $experiment = app(StartExperiment::class)->handle($current, $next, Strategy::REASON_STACKED_ON_SUCCESS);

        $this->assertNull($experiment->review_at);
        $this->assertFalse($experiment->isUnderReview());
    }

    public function test_it_refuses_to_start_from_a_superseded_version(): void
    {
        $current = Strategy::factory()->create(['status' => Strategy::STATUS_SUPERSEDED]);

        $next = new AuthoredStrategy(
            interventionPoint: Strategy::POINT_CUE,
            approach: 'anything',
            rationale: null,
            promptVersion: 'mcp@1',
        );

        $this->expectException(StrategyTransitionException::class);

        app(StartExperiment::class)->handle($current, $next, Strategy::REASON_STACKED_ON_SUCCESS);
    }

    public function test_it_rejects_a_negative_review_run_length(): void
    {
        $current = $this->activeStrategy();

        $next = new AuthoredStrategy(Strategy::POINT_CUE, 'x', null);

        $this->expectException(InvalidArgumentException::class);

        try {
            app(StartExperiment::class)->handle(
                $current,
                $next,
                Strategy::REASON_STACKED_ON_SUCCESS,
                reviewAfterDays: -1,
            );
        } finally {
            // No new version was written; the guard fails before any mutation.
            $this->assertSame(1, $current->intention->strategies()->count());
            $this->assertSame(Strategy::STATUS_ACTIVE, $current->fresh()->status);
        }
    }

    /**
     * "Keep the current cadence" means the plan keeps running. A loop with one
     * action per meal must not come out of a new version with one meal.
     */
    public function test_keeping_the_cadence_carries_every_running_action_forward(): void
    {
        $this->travelTo('2026-08-24 12:00:00');

        $current = $this->activeStrategy();
        $breakfast = $this->liveAction($current, ['title' => 'Plate breakfast', 'recurrence' => 'daily', 'series_started_at' => '2026-08-01 08:00:00']);
        $lunch = $this->liveAction($current, ['title' => 'Plate lunch', 'recurrence' => 'weekdays', 'series_started_at' => '2026-08-03 13:00:00']);
        $snack = Action::factory()->for($current->intention)->anchored()->create(['strategy_id' => $current->id, 'title' => 'Put the bowl away']);

        $next = $this->startNext($current);

        $carried = $next->actions()->orderBy('id')->get();

        $this->assertSame(['Plate breakfast', 'Plate lunch', 'Put the bowl away'], $carried->pluck('title')->all());
        $this->assertSame(['daily', 'weekdays', null], $carried->pluck('recurrence')->all());
        $this->assertSame(
            ['2026-08-25 08:00', '2026-08-24 13:00', null],
            $carried->map(fn (Action $action): ?string => $action->series_started_at?->format('Y-m-d H:i'))->all(),
        );
        $this->assertSame('after brushing my teeth', $carried[2]->metadata['anchor']);
        $this->assertSame(
            [$breakfast->id, $lunch->id, $snack->id],
            $carried->map(fn (Action $action): int => $action->metadata['inherited_from_action_id'])->all(),
        );

        // The originals stay with the version they ran under, retired.
        $this->assertSame(3, $current->actions()->where('status', Action::STATUS_ARCHIVED)->count());
    }

    public function test_a_single_action_keeps_its_routine_when_it_is_retitled(): void
    {
        $current = $this->activeStrategy();
        $action = $this->liveAction($current, ['title' => 'Bench day', 'recurrence' => 'daily']);
        $routine = ActionExercise::factory()->count(2)->create(['action_id' => $action->id]);

        $carried = $this->startNext($current)->actions()->sole();

        $this->assertSame('Lay it out the night before.', $carried->title);
        $this->assertSame($this->routineOf($routine), $this->routineOf($carried->actionExercises));
    }

    public function test_each_carried_action_keeps_its_own_routine(): void
    {
        $current = $this->activeStrategy();
        $push = $this->liveAction($current, ['title' => 'Push day', 'recurrence' => 'daily']);
        $pull = $this->liveAction($current, ['title' => 'Pull day', 'recurrence' => 'daily']);
        $pushRoutine = ActionExercise::factory()->count(2)->create(['action_id' => $push->id]);
        $pullRoutine = ActionExercise::factory()->count(1)->create(['action_id' => $pull->id]);

        $carried = $this->startNext($current)->actions()->orderBy('id')->get();

        $this->assertSame($this->routineOf($pushRoutine), $this->routineOf($carried[0]->actionExercises));
        $this->assertSame($this->routineOf($pullRoutine), $this->routineOf($carried[1]->actionExercises));
    }

    /** Its one occasion has been and gone, so there is no cadence to keep. */
    public function test_a_finished_one_off_is_not_brought_back(): void
    {
        $this->travelTo('2026-08-24 12:00:00');

        $current = $this->activeStrategy();
        $this->liveAction($current, ['title' => 'Plate breakfast', 'recurrence' => 'daily', 'series_started_at' => '2026-08-01 08:00:00']);
        $this->liveAction($current, ['title' => 'Plate lunch', 'recurrence' => 'daily', 'series_started_at' => '2026-08-01 13:00:00']);
        $this->liveAction($current, ['title' => 'Buy the bowls', 'recurrence' => null, 'series_started_at' => '2026-08-10 09:00:00']);

        $this->assertSame(
            ['Plate breakfast', 'Plate lunch'],
            $this->startNext($current)->actions()->orderBy('id')->pluck('title')->all(),
        );
    }

    /** The other half of the choice: a new cadence is the whole plan. */
    public function test_a_new_cadence_replaces_every_action(): void
    {
        $current = $this->activeStrategy();
        $this->liveAction($current, ['title' => 'Plate breakfast', 'recurrence' => 'daily']);
        $this->liveAction($current, ['title' => 'Plate lunch', 'recurrence' => 'daily']);

        $next = $this->startNext($current, new AuthoredAction('Plate dinner', null, 'clock', '18:30', 'daily', null));

        $this->assertSame(['Plate dinner'], $next->actions()->pluck('title')->all());
        $this->assertSame(1, $current->intention->actions()->where('status', Action::STATUS_ACTIVE)->count());
    }

    /** @param  array<string, mixed>  $attributes */
    private function liveAction(Strategy $current, array $attributes): Action
    {
        return Action::factory()->for($current->intention)->create([
            'strategy_id' => $current->id,
            'status' => Action::STATUS_ACTIVE,
            ...$attributes,
        ]);
    }

    private function startNext(Strategy $current, ?AuthoredAction $revisedAction = null): Strategy
    {
        return app(StartExperiment::class)->handle(
            $current,
            new AuthoredStrategy(Strategy::POINT_CUE, 'Lay it out the night before.', null),
            Strategy::REASON_RESTRATEGIZED_ON_FAILURE,
            revisedAction: $revisedAction,
        );
    }

    /**
     * @param  Collection<int, ActionExercise>  $routine
     * @return array<int, array<string, int>>
     */
    private function routineOf(Collection $routine): array
    {
        return $routine
            ->map(fn (ActionExercise $row): array => $row->only(['exercise_id', 'position', 'target_sets', 'target_reps']))
            ->values()
            ->all();
    }
}
