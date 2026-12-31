<?php

namespace Tests\Feature\Settings;

use App\Models\Action;
use App\Models\Intention;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TimezoneScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The screen itself renders through app.blade.php's @vite — this
        // suite must stay green on a fresh clone that has never run
        // `npm run build`.
        $this->withoutVite();
    }

    public function test_the_screen_shows_the_stored_timezone(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);

        $this->actingAs($user)->get(route('timezone.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/timezone')
                ->where('timezone', 'Australia/Brisbane')
                ->has('timezones'));
    }

    /**
     * Browsers report old names the list does not offer — Chrome says
     * `Asia/Calcutta` for all of India — so the screen needs to know which
     * option each one means.
     */
    public function test_the_screen_knows_which_option_an_old_name_means(): void
    {
        $this->actingAs(User::factory()->create())->get(route('timezone.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('modernNames', function ($names): bool {
                    $names = collect($names);

                    return $names->get('Asia/Calcutta') === 'Asia/Kolkata'
                        && $names->get('US/Pacific') === 'America/Los_Angeles'
                        && ! $names->has('Asia/Kolkata')
                        && $names->every(fn (string $name): bool => in_array($name, timezone_identifiers_list(), true));
                }));
    }

    public function test_changing_the_timezone_re_anchors_future_occurrences(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => 'daily',
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => now()->subDays(2),
        ]);
        $future = $action->occurrences()->create(['scheduled_for' => now()->addDay()]);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'Europe/London'])
            ->assertRedirect();

        $this->assertSame('Europe/London', $user->refresh()->timezone);
        $this->assertDatabaseMissing('occurrences', ['id' => $future->id]);
    }

    public function test_an_unknown_identifier_is_rejected(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'Mars/Olympus_Mons'])
            ->assertSessionHasErrors('timezone');

        $this->assertSame('Australia/Brisbane', $user->refresh()->timezone);
    }

    /**
     * `timezone_identifiers_list()` excludes backward-compat aliases —
     * `US/Pacific` has no entry in it on this PHP build. Without pushing the
     * user's own stored zone into the option list, the controlled <select>
     * would have no matching <option>, the browser would fall back to its
     * first entry, and Inertia's <Form> would serialise that on Save —
     * silently rewriting an untouched user's zone to something else.
     */
    public function test_a_stored_legacy_alias_stays_selectable_and_survives_an_untouched_save(): void
    {
        $this->assertNotContains(
            'US/Pacific',
            timezone_identifiers_list(),
            'This pin assumes US/Pacific is a legacy alias on the running PHP build; if that ever changes, pick another alias.'
        );

        $user = User::factory()->create(['timezone' => 'US/Pacific']);

        $this->actingAs($user)->get(route('timezone.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/timezone')
                ->where('timezone', 'US/Pacific')
                ->where('timezones', fn ($timezones) => collect($timezones)->contains('US/Pacific')));

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'US/Pacific'])
            ->assertRedirect();

        $this->assertSame('US/Pacific', $user->refresh()->timezone);
    }

    /**
     * A schedule that has not begun yet moves with the user like every other:
     * same local date, same local time, new zone. It is carried across rather
     * than rolled forward, because nextAnchorAfter() always advances at least
     * once and would jump a whole cadence past the start the user chose.
     */
    public function test_a_future_daily_action_keeps_its_local_date_and_time(): void
    {
        $this->travelTo('2026-08-24 02:00:00');

        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => 'daily',
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => CarbonImmutable::parse('2026-08-31 08:47', 'Australia/Brisbane')->utc(),
        ]);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'Europe/London'])
            ->assertRedirect();

        $this->assertSame('2026-08-31 08:47', $this->localAnchor($action, 'Europe/London'));
    }

    /**
     * For a one-off, nextAnchorAfter() returns null and control falls to
     * firstOccurrence(), which places it today-or-tomorrow — yanking a date
     * three weeks out to within 24 hours. It keeps its date instead.
     */
    public function test_a_future_one_off_keeps_its_local_date_and_time(): void
    {
        $this->travelTo('2026-08-24 02:00:00');

        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => null,
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => CarbonImmutable::parse('2026-09-14 07:30', 'Australia/Brisbane')->utc(),
        ]);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'Europe/London'])
            ->assertRedirect();

        $this->assertSame('2026-09-14 07:30', $this->localAnchor($action, 'Europe/London'));
    }

    /**
     * The way it was found: re-anchoring for the first zone leaves the series
     * starting in the future, and the second change then skipped it, stranding
     * an 08:47 action at 23:47.
     */
    public function test_changing_the_timezone_and_back_returns_to_the_same_time_of_day(): void
    {
        $this->travelTo('2026-08-24 02:00:00');

        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => 'daily',
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => CarbonImmutable::parse('2026-08-20 08:47', 'Australia/Brisbane')->utc(),
        ]);

        foreach (['America/New_York', 'Australia/Brisbane'] as $timezone) {
            $this->actingAs($user)
                ->patch(route('timezone.update'), ['timezone' => $timezone])
                ->assertRedirect();
        }

        // 08:47 on the 24th has already gone by in Brisbane, so the next one is
        // the 25th — not a slot behind now, which would read as a miss.
        $this->assertSame('2026-08-25 08:47', $this->localAnchor($action, 'Australia/Brisbane'));
    }

    private function localAnchor(Action $action, string $timezone): string
    {
        return $action->fresh()->series_started_at->setTimezone($timezone)->format('Y-m-d H:i');
    }

    /**
     * Re-submitting the already-stored zone — e.g. pressing Save without
     * touching the control — has nothing to move. Uses a genuinely stale
     * action so this pins the no-op guard itself rather than piggy-backing
     * on the staleness filter.
     */
    public function test_a_no_op_save_does_not_touch_anything(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => 'daily',
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => now()->subDays(2),
        ]);
        $originalAnchor = $action->series_started_at;
        $future = $action->occurrences()->create(['scheduled_for' => now()->addDay()]);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => 'Australia/Brisbane'])
            ->assertRedirect();

        $this->assertDatabaseHas('occurrences', ['id' => $future->id]);
        $this->assertTrue($action->fresh()->series_started_at->equalTo($originalAnchor));
    }

    /**
     * A user who has never set a timezone stores null, and the app default
     * (config('app.timezone')) is what the edit screen shows and what
     * re-submitting unchanged sends back. previousTimezone has to be
     * computed as that default, not left null, so this still lands on the
     * no-op guard — otherwise it would always disagree with the submitted
     * value and run ReanchorsSeries::forActions() on a save that changed
     * nothing, advancing series_started_at and deleting unlogged future
     * occurrences.
     */
    public function test_a_null_stored_timezone_saving_the_app_default_leaves_the_schedule_alone(): void
    {
        $user = User::factory()->create(['timezone' => null]);
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'metadata' => ['schedule_kind' => 'clock'],
            'recurrence' => 'daily',
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => now()->subDays(2),
        ]);
        $originalAnchor = $action->series_started_at;
        $future = $action->occurrences()->create(['scheduled_for' => now()->addDay()]);

        $this->actingAs($user)
            ->patch(route('timezone.update'), ['timezone' => (string) config('app.timezone')])
            ->assertRedirect();

        $this->assertSame((string) config('app.timezone'), $user->refresh()->timezone);
        $this->assertDatabaseHas('occurrences', ['id' => $future->id]);
        $this->assertTrue($action->fresh()->series_started_at->equalTo($originalAnchor));
    }

    /** Pressing Save without a change still deserves the same answer. */
    public function test_saving_the_timezone_is_confirmed(): void
    {
        $user = User::factory()->create(['timezone' => 'Australia/Brisbane']);

        foreach (['Europe/London', 'Europe/London'] as $timezone) {
            $this->actingAs($user)
                ->patch(route('timezone.update'), ['timezone' => $timezone])
                ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Timezone updated.']);
        }
    }
}
