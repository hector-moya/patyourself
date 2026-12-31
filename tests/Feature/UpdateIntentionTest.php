<?php

namespace Tests\Feature;

use App\Actions\UpdateIntention;
use App\Models\Action;
use App\Models\ActionLog;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UpdateIntentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_activating_a_paused_loop_reanchors_a_stale_clock_action(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $stale = Carbon::now()->subDays(3)->setTime(21, 30);
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $stale,
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $this->assertTrue($action->fresh()->series_started_at->isFuture());
    }

    public function test_activating_leaves_anchored_actions_alone(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => null,
            'series_started_at' => null,
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $this->assertNull($action->fresh()->series_started_at);
    }

    public function test_a_plain_title_edit_does_not_touch_schedules(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_ACTIVE]);

        $stale = Carbon::now()->subDays(3)->setTime(21, 30);
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $stale,
        ]);

        app(UpdateIntention::class)->handle($intention, ['title' => 'Renamed']);

        $this->assertTrue($action->fresh()->series_started_at->equalTo($stale));
    }

    public function test_activating_a_stale_weekly_action_keeps_its_original_weekday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-21 14:00:00', 'UTC')); // a Wednesday

        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $staleSunday = Carbon::parse('2026-01-11 10:00:00', 'UTC'); // a stale Sunday
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'weekly',
            'series_started_at' => $staleSunday,
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $fresh = $action->fresh();
        $this->assertTrue($fresh->series_started_at->isFuture());
        $this->assertSame(Carbon::SUNDAY, $fresh->series_started_at->dayOfWeek);
        $this->assertSame('10:00', $fresh->series_started_at->format('H:i'));
    }

    public function test_activating_leaves_a_future_dated_pending_action_untouched(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $future = Carbon::now()->addDays(3)->setTime(9, 0);
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $future,
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $this->assertTrue($action->fresh()->series_started_at->equalTo($future));
    }

    public function test_reactivating_purges_an_unlogged_future_occurrence_on_a_stale_action(): void
    {
        Carbon::setTestNow('2026-08-24 12:00:00');

        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $stale = Carbon::parse('2026-08-20 09:00:00');
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $stale,
        ]);

        $future = Occurrence::factory()->for($action)->create([
            'scheduled_for' => Carbon::parse('2026-08-24 21:00:00'),
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $this->assertDatabaseMissing('occurrences', ['id' => $future->id]);
    }

    public function test_reactivating_never_deletes_a_logged_future_occurrence(): void
    {
        Carbon::setTestNow('2026-08-24 12:00:00');

        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $stale = Carbon::parse('2026-08-20 09:00:00');
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $stale,
        ]);

        $logged = Occurrence::factory()->for($action)->create([
            'scheduled_for' => Carbon::parse('2026-08-24 21:00:00'),
        ]);
        ActionLog::factory()->for($action)->for($logged)->create();

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        // The record is append-only. A future slot that already carries an
        // outcome is evidence, not a phantom of the cadence being left behind.
        $this->assertDatabaseHas('occurrences', ['id' => $logged->id]);
    }

    public function test_reactivating_leaves_a_past_occurrence_alone(): void
    {
        Carbon::setTestNow('2026-08-24 12:00:00');

        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_PAUSED]);

        $stale = Carbon::parse('2026-08-20 09:00:00');
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => $stale,
        ]);

        $past = Occurrence::factory()->for($action)->create([
            'scheduled_for' => Carbon::parse('2026-08-22 09:00:00'),
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $this->assertDatabaseHas('occurrences', ['id' => $past->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Archived is as stopped as paused. Bringing the loop back with its old
     * anchor would materialise every occasion it was away for.
     */
    public function test_activating_an_archived_loop_reanchors_a_stale_clock_action(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $intention = Intention::factory()->for($user)->create(['status' => Intention::STATUS_ARCHIVED]);
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
            'recurrence' => 'daily',
            'series_started_at' => Carbon::now()->subDays(30)->setTime(21, 30),
        ]);

        app(UpdateIntention::class)->handle($intention, ['status' => Intention::STATUS_ACTIVE]);

        $anchor = $action->fresh()->series_started_at;

        $this->assertTrue($anchor->isFuture());
        $this->assertSame('21:30', $anchor->format('H:i'));
    }
}
