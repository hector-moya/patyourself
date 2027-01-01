<?php

namespace Tests\Feature\QuickLog;

use App\Models\Action;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuickLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Every route this controller answers renders a Blade view
        // (quick-log or errors/link-expired), both carrying @vite — this
        // suite must stay green on a fresh clone that has never run
        // `npm run build`.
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

    private function signedUrl(Occurrence $occurrence, string $outcome, ?string $expiry = null): string
    {
        return URL::temporarySignedRoute(
            'occurrences.quick-log',
            $expiry ? now()->parse($expiry) : now()->addDays(7),
            ['occurrence' => $occurrence->id, 'outcome' => $outcome],
        );
    }

    /**
     * Mail scanners and link previews open every address in a message. A link
     * that recorded on being opened would let one of them answer for the
     * person, in a record that cannot be changed afterwards.
     */
    #[DataProvider('oneClickOutcomes')]
    public function test_opening_a_link_records_nothing_and_asks_first(string $outcome, string $button): void
    {
        $occurrence = $this->occurrence();
        $url = $this->signedUrl($occurrence, $outcome);

        $this->get($url)
            ->assertOk()
            ->assertSee($occurrence->action->title)
            ->assertSee('Not recorded yet')
            ->assertSee($button)
            ->assertSee('action="'.e($url).'"', false)
            ->assertSee('method="POST"', false);
        $this->head($url)->assertOk();

        $this->assertDatabaseCount('action_logs', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function oneClickOutcomes(): array
    {
        return [
            'done' => ['completed', 'Record as done'],
            'did not happen' => ['skipped', "Record that it didn't happen"],
        ];
    }

    /**
     * Links work for seven days, so the page says which occasion it is about,
     * on the clock of the person it belongs to.
     */
    public function test_it_names_the_occasion_on_the_persons_own_clock(): void
    {
        $occurrence = $this->occurrence();
        $occurrence->action->intention->user->update(['timezone' => 'Australia/Brisbane']);
        $occurrence->update(['scheduled_for' => '2026-12-30T21:30:00+00:00']);

        $this->get($this->signedUrl($occurrence, 'completed'))->assertSee('Thu 31 Dec, 07:30');
    }

    /** Neither answer may be the right one, and then the occasion is in the app. */
    public function test_it_offers_a_way_to_record_something_else(): void
    {
        $occurrence = $this->occurrence();

        $this->get($this->signedUrl($occurrence, 'completed'))
            ->assertSee('href="'.route('training.session.show', $occurrence).'"', false);
    }

    public function test_a_signed_link_logs_the_outcome_without_a_login(): void
    {
        $occurrence = $this->occurrence();

        $response = $this->post($this->signedUrl($occurrence, 'completed'));

        $response->assertOk();
        $response->assertSee('Marked');
        $response->assertSee('Completed');
        // No gamification: the confirmation states the fact, not a cheer.
        $response->assertDontSee('Nice work!');

        $this->assertDatabaseHas('action_logs', [
            'occurrence_id' => $occurrence->id,
            'outcome' => 'completed',
        ]);
    }

    public function test_skipped_is_also_loggable_in_one_click(): void
    {
        $occurrence = $this->occurrence();

        $this->post($this->signedUrl($occurrence, 'skipped'))->assertOk();

        $this->assertDatabaseHas('action_logs', ['occurrence_id' => $occurrence->id, 'outcome' => 'skipped']);
    }

    public function test_failed_is_not_available_in_one_click(): void
    {
        $occurrence = $this->occurrence();

        $this->get($this->signedUrl($occurrence, 'failed'))->assertNotFound();
        $this->post($this->signedUrl($occurrence, 'failed'))->assertNotFound();

        $this->assertDatabaseCount('action_logs', 0);
    }

    #[DataProvider('methods')]
    public function test_an_unsigned_url_is_rejected(string $method): void
    {
        $occurrence = $this->occurrence();

        $response = $this->call($method, "/o/{$occurrence->id}/completed");

        $response->assertForbidden();
        // Never a redirect to login carrying the intended URL — there is no
        // session to send it back to, so the response must render in place.
        $response->assertHeaderMissing('Location');
        $response->assertSee('This link has expired');

        $this->assertDatabaseCount('action_logs', 0);
    }

    /**
     * Opening and confirming are refused alike: a page left open past the
     * seventh day still has its button.
     *
     * @return array<string, array{string}>
     */
    public static function methods(): array
    {
        return ['opening it' => ['GET'], 'confirming it' => ['POST']];
    }

    #[DataProvider('methods')]
    public function test_an_expired_link_is_rejected(string $method): void
    {
        $occurrence = $this->occurrence();
        $url = $this->signedUrl($occurrence, 'completed');

        $this->travel(8)->days();

        $response = $this->call($method, $url);

        $response->assertForbidden();
        $response->assertHeaderMissing('Location');
        $response->assertSee('This link has expired');

        $this->assertDatabaseCount('action_logs', 0);
    }

    public function test_a_second_click_does_not_write_a_second_outcome(): void
    {
        $occurrence = $this->occurrence();
        $url = $this->signedUrl($occurrence, 'completed');

        $this->post($url)->assertOk();
        $this->post($url)->assertOk()->assertSee('already logged', false);

        $this->assertDatabaseCount('action_logs', 1);
    }

    /** The other link in the same email, opened after the first was used. */
    public function test_a_link_to_an_answered_occasion_offers_nothing_to_confirm(): void
    {
        $occurrence = $this->occurrence();
        $this->post($this->signedUrl($occurrence, 'completed'))->assertOk();

        $this->get($this->signedUrl($occurrence, 'skipped'))
            ->assertOk()
            ->assertSee('already logged', false)
            ->assertSee('Completed')
            ->assertDontSee('<form', false);
    }

    /**
     * The signature covers the route parameters, including the occurrence id.
     * Swapping in a different occurrence after the fact must fail closed — with
     * no session, the signature *is* the authorization for which occasion gets
     * written.
     */
    public function test_a_signed_url_cannot_be_repointed_at_a_different_occurrence(): void
    {
        $occurrence = $this->occurrence();
        $otherOccurrence = $this->occurrence();

        $url = $this->signedUrl($occurrence, 'completed');
        $tampered = str_replace(
            "/o/{$occurrence->id}/completed",
            "/o/{$otherOccurrence->id}/completed",
            $url,
        );

        $this->get($tampered)->assertForbidden();
        $this->post($tampered)->assertForbidden();

        $this->assertDatabaseCount('action_logs', 0);
    }

    /**
     * Outcomes are append-only, so the page must not promise otherwise. A
     * mis-tap is answered with a note, and the link goes where one is written.
     */
    public function test_it_does_not_promise_that_the_outcome_can_be_changed(): void
    {
        $occurrence = $this->occurrence();
        $url = $this->signedUrl($occurrence, 'completed');
        $record = route('loops.record', $occurrence->action->intention_id);

        foreach (['first click', 'second click'] as $click) {
            $this->post($url)
                ->assertOk()
                ->assertDontSee('You can change this')
                ->assertSee('stays as it was logged')
                ->assertSee('href="'.$record.'"', false);
        }
    }
}
