<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * The screen that explains "the PatYourSelf connector".
 *
 * A blind first-run walkthrough found the connector named on three screens and
 * explained on none, so a new user read it as "this app cannot be used".
 */
class ClaudeConnectorScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/settings/claude')->assertRedirect('/login');
    }

    public function test_it_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/settings/claude')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/claude'));
    }

    /**
     * Connecting needs a verified account, so the page that explains it sits
     * behind the same gate as the rest of the verified settings.
     */
    public function test_unverified_users_are_sent_to_verify(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/settings/claude')
            ->assertRedirect('/email/verify');
    }
}
