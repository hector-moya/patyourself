<?php

namespace Tests\Feature\Inbox;

use App\Models\Action;
use App\Models\Intention;
use App\Models\Occurrence;
use App\Models\User;
use App\Notifications\ActionDueNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InboxControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function notify(User $user, string $title = 'Meditate'): Occurrence
    {
        $intention = Intention::factory()->for($user)->create([
            'title' => $title,
            'status' => Intention::STATUS_ACTIVE,
        ]);
        $action = Action::factory()->for($intention)->create([
            'status' => Action::STATUS_ACTIVE,
        ]);
        $occurrence = Occurrence::factory()->for($action)->create([
            'fired_at' => Carbon::parse('2026-06-15T07:00:00+00:00'),
        ]);
        $user->notify(new ActionDueNotification($occurrence));

        return $occurrence;
    }

    public function test_index_lists_only_the_users_own_notifications(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $this->notify(User::factory()->create()); // another user's

        $this->actingAs($user)
            ->get('/inbox')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('inbox')
                ->has('notifications', 1)
                ->where('notifications.0.title', 'Meditate')
            );
    }

    public function test_index_lists_newest_first(): void
    {
        $user = User::factory()->create();
        $this->travelTo(now()->subMinute());
        $this->notify($user, 'Older');
        $this->travelBack();
        $this->notify($user, 'Newer');

        $this->actingAs($user)
            ->get('/inbox')
            ->assertInertia(fn (Assert $page) => $page->where('notifications.0.title', 'Newer'));
    }

    public function test_mark_read_marks_a_single_notification_read(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $id = $user->notifications()->first()->id;

        $this->actingAs($user)->patch("/inbox/{$id}/read")->assertRedirect();

        $this->assertCount(0, $user->fresh()->unreadNotifications);
    }

    public function test_mark_read_404s_for_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $this->notify($owner);
        $id = $owner->notifications()->first()->id;

        $this->actingAs(User::factory()->create())
            ->patch("/inbox/{$id}/read")
            ->assertNotFound();

        $this->assertCount(1, $owner->fresh()->unreadNotifications);
    }

    public function test_mark_all_read_marks_every_notification_read(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $this->notify($user);

        $this->actingAs($user)->patch('/inbox/read-all')->assertRedirect();

        $this->assertCount(0, $user->fresh()->unreadNotifications);
    }

    public function test_guests_cannot_reach_the_inbox(): void
    {
        $this->get('/inbox')->assertRedirect();
        $this->patch('/inbox/read-all')->assertRedirect();
    }

    public function test_index_defaults_type_to_action_due_for_legacy_cues(): void
    {
        $user = User::factory()->create();
        $this->notify($user);

        $this->actingAs($user)
            ->get('/inbox')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('notifications.0.type', 'action_due'));
    }

    /**
     * A loop can carry several actions, so its name alone leaves their cues
     * reading the same.
     */
    public function test_a_cue_names_the_action_it_is_for(): void
    {
        $user = User::factory()->create();
        $occurrence = $this->notify($user, 'Morning pages');
        $occurrence->action->update(['title' => 'Write three pages']);

        $this->actingAs($user)
            ->get('/inbox')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.0.title', 'Morning pages')
                ->where('notifications.0.action_title', 'Write three pages'));
    }

    /**
     * The id comes out of a stored payload, so it is looked up among the
     * user's own actions only.
     */
    public function test_a_cue_never_names_someone_elses_action(): void
    {
        $user = User::factory()->create();
        $this->notify($user);
        $foreign = Action::factory()->for(Intention::factory()->for(User::factory()))->create();
        $notification = $user->notifications()->first();
        $notification->update(['data' => [...$notification->data, 'action_id' => $foreign->id]]);

        $this->actingAs($user)
            ->get('/inbox')
            ->assertInertia(fn (Assert $page) => $page->where('notifications.0.action_title', null));
    }

    public function test_the_actions_are_read_in_one_query(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $i) {
            $this->notify($user, "Loop {$i}");
        }

        DB::enableQueryLog();
        $this->actingAs($user)->get('/inbox')->assertOk();

        $this->assertCount(1, collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'from "actions"')));
    }

    /**
     * The day and the time are the user's, as everywhere else. The server says
     * whether it was today: a browser and a server can disagree on that.
     */
    public function test_a_cue_says_when_it_fired_on_the_users_clock(): void
    {
        $this->travelTo('2026-06-15T20:00:00+00:00');
        $user = User::factory()->create(['timezone' => 'Australia/Melbourne']);
        $this->notify($user);

        $this->actingAs($user)
            ->get('/inbox')
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.0.fired_at', '2026-06-15T17:00:00+10:00')
                ->where('notifications.0.fired_today', false));

        $this->travelTo('2026-06-15T13:00:00+00:00');

        $this->actingAs($user)
            ->get('/inbox')
            ->assertInertia(fn (Assert $page) => $page->where('notifications.0.fired_today', true));
    }
}
