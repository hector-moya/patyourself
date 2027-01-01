<?php

namespace Tests\Feature\Notifications;

use App\Models\Action;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\User;
use App\Notifications\ActionDueNotification;
use App\Notifications\DailyDigestNotification;
use App\Services\Scheduling\TodaysOccasion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The reminder mail is the app's only unauthenticated write, so a link that
 * merely looks right is not good enough — every assertion here follows the
 * generated link through the real route rather than pattern-matching its
 * string, per QuickLogController's own test suite.
 *
 * Each URL is also required to sit inside a real `href="..."` attribute, not
 * merely appear somewhere in the rendered body: a plain-text URL (no anchor
 * tag at all) would satisfy a bare substring match just as readily as a real
 * link, which is exactly how this suite once passed against mail with no
 * clickable links in it.
 */
class QuickLogLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Following a generated link back through $this->get() renders the
        // quick-log Blade view, which carries @vite — this suite must stay
        // green on a fresh clone that has never run `npm run build`.
        $this->withoutVite();
    }

    private function occurrence(): Occurrence
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create(['status' => Action::STATUS_ACTIVE]);

        return $action->occurrences()->create([
            'scheduled_for' => now()->subHour(),
            'fired_at' => now()->subHour(),
        ]);
    }

    /** Open the link as a person would, then press the button on the page. */
    private function confirm(string $url): void
    {
        $page = $this->get($url)->assertOk();

        preg_match('#<form[^>]* action="([^"]+)"#', (string) $page->getContent(), $form);
        $this->assertNotEmpty($form, 'The page a mail link opens should carry a form to confirm it.');

        $this->post(html_entity_decode($form[1]))->assertOk();
    }

    public function test_the_cue_mail_carries_a_working_done_link(): void
    {
        $occurrence = $this->occurrence();
        $user = $occurrence->action->intention->user;
        $user->update(['email_reminders' => User::EMAIL_REMINDERS_EVERY_CUE]);

        $mail = (new ActionDueNotification($occurrence))->toMail($user);
        $rendered = (string) $mail->render();

        // Matching only inside href="..." is what tells a real <a href> apart
        // from the URL merely appearing as plain body text.
        preg_match('#href="(https?://[^"]+/o/\d+/completed[^"]*)"#', $rendered, $matches);
        $this->assertNotEmpty($matches, 'The cue mail should carry a one-click Done link inside a real href.');

        $this->confirm(html_entity_decode($matches[1]));
        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrence->id, 'outcome' => 'completed']);
    }

    public function test_the_cue_mail_carries_a_working_skipped_link(): void
    {
        $occurrence = $this->occurrence();
        $user = $occurrence->action->intention->user;
        $user->update(['email_reminders' => User::EMAIL_REMINDERS_EVERY_CUE]);

        $mail = (new ActionDueNotification($occurrence))->toMail($user);
        $rendered = (string) $mail->render();

        preg_match('#href="(https?://[^"]+/o/\d+/skipped[^"]*)"#', $rendered, $matches);
        $this->assertNotEmpty($matches, 'The cue mail should carry a one-click Didn\'t-happen link inside a real href.');

        $this->confirm(html_entity_decode($matches[1]));
        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrence->id, 'outcome' => 'skipped']);
    }

    public function test_the_cue_mail_has_no_one_click_failed_link(): void
    {
        $occurrence = $this->occurrence();
        $user = $occurrence->action->intention->user;
        $user->update(['email_reminders' => User::EMAIL_REMINDERS_EVERY_CUE]);

        $mail = (new ActionDueNotification($occurrence))->toMail($user);
        $rendered = (string) $mail->render();

        preg_match('#href="(https?://[^"]+/o/\d+/failed[^"]*)"#', $rendered, $matches);
        $this->assertEmpty($matches, 'A failed outcome must never be a one-click link — it needs the user\'s own reason.');

        // The failure path must still be a real link into the app — plain
        // text with no anchor would leave the mail with no clickable route
        // into the app for this outcome at all.
        preg_match('#href="('.preg_quote(route('training.session.show', $occurrence), '#').')"#', $rendered, $failureLink);
        $this->assertNotEmpty($failureLink, 'The failure outcome must deep-link into the app as a real anchor, not plain text.');

        // And it must open where the reason can be written.
        $this->actingAs($user)->get($failureLink[1])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('training/session')
                ->where('occurrence_id', $occurrence->id)
                ->where('logged_outcome', null));
    }

    public function test_the_digest_carries_a_working_done_link_per_row_not_just_the_first(): void
    {
        $occurrenceOne = $this->occurrence();
        $occurrenceTwo = $this->occurrence();
        $user = $occurrenceOne->action->intention->user;

        $occasions = collect([
            new TodaysOccasion(
                action: $occurrenceOne->action,
                occurrence: $occurrenceOne,
                scheduledFor: $occurrenceOne->scheduled_for->toImmutable(),
                due: TodaysOccasion::DUE_NOW,
            ),
            new TodaysOccasion(
                action: $occurrenceTwo->action,
                occurrence: $occurrenceTwo,
                scheduledFor: $occurrenceTwo->scheduled_for->toImmutable(),
                due: TodaysOccasion::DUE_NOW,
            ),
        ]);

        $mail = (new DailyDigestNotification($occasions))->toMail($user);
        $rendered = (string) $mail->render();

        preg_match_all('#href="(https?://[^"]+/o/\d+/completed[^"]*)"#', $rendered, $matches);
        $this->assertCount(2, $matches[1], 'Each digest row should carry its own Done link inside a real href.');

        $this->confirm(html_entity_decode($matches[1][0]));
        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrenceOne->id, 'outcome' => 'completed']);

        $this->confirm(html_entity_decode($matches[1][1]));
        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrenceTwo->id, 'outcome' => 'completed']);
    }

    public function test_the_digest_skips_links_for_a_cue_anchored_row_with_no_occurrence_yet(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => null,
            'recurrence' => null,
        ]);

        $occasions = collect([
            new TodaysOccasion(
                action: $action,
                occurrence: null,
                scheduledFor: null,
                due: TodaysOccasion::ANCHORED,
            ),
        ]);

        $mail = (new DailyDigestNotification($occasions))->toMail($user);
        $rendered = (string) $mail->render();

        preg_match('#https?://[^"\s]+/o/\d+/(completed|skipped)[^"\s]*#', $rendered, $matches);
        $this->assertEmpty($matches, 'An action with no occurrence yet has nothing to log against.');
    }

    /**
     * The mirror of the test above: beginning to record (the gym module's
     * MaterialisesOccasion) is a second way an occasion comes into being,
     * alongside logging one. A cue-anchored row that is mid-session — its
     * occasion stamped, no verdict pressed yet — is not the "nothing has
     * happened to it" case, so it must carry its links same as any other row.
     *
     * Killing mutation: change `toMail`'s `$occasion->occurrence !== null`
     * check to something that only recognises a *logged* occurrence (e.g.
     * `$occasion->occurrence?->log !== null`). This row's occurrence carries
     * no log yet, so the links would disappear and this test would fail.
     */
    public function test_the_digest_carries_links_for_a_cue_anchored_row_whose_occasion_has_been_materialised_but_not_logged(): void
    {
        $user = User::factory()->create();
        $loop = Intention::factory()->for($user)->create();
        $action = Action::factory()->for($loop, 'intention')->create([
            'status' => Action::STATUS_ACTIVE,
            'series_started_at' => null,
            'recurrence' => null,
        ]);

        // Mid-session: MaterialisesOccasion has already stamped today's
        // occurrence for this cue-anchored action, but no verdict has been
        // pressed yet, so there is no ActionLog.
        $occurrence = $action->occurrences()->create(['scheduled_for' => now()]);

        $occasions = collect([
            new TodaysOccasion(
                action: $action,
                occurrence: $occurrence,
                scheduledFor: null,
                due: TodaysOccasion::ANCHORED,
            ),
        ]);

        $mail = (new DailyDigestNotification($occasions))->toMail($user);
        $rendered = (string) $mail->render();

        preg_match('#href="(https?://[^"]+/o/\d+/completed[^"]*)"#', $rendered, $matches);
        $this->assertNotEmpty($matches, 'A cue-anchored row with a materialised occasion should carry a one-click Done link.');

        $this->confirm(html_entity_decode($matches[1]));
        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrence->id, 'outcome' => 'completed']);
    }
}
