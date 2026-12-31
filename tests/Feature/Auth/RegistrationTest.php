<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    /**
     * Every schedule in the app derives from this, and the settings screen used
     * to be its only writer — so a new account ran silently on
     * config('app.timezone') until someone thought to go and look.
     */
    public function test_registering_captures_the_browsers_timezone(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'timezone' => 'Europe/London',
        ]);

        $this->assertSame('Europe/London', User::firstWhere('email', 'test@example.com')->timezone);
    }

    /**
     * `timezone_identifiers_list()` drops the old names, and browsers do still
     * report them: Chrome says `Asia/Calcutta` for all of India. Servers differ
     * on which old names they know, so what is stored is the modern one.
     */
    #[DataProvider('oldTimezoneNames')]
    public function test_an_old_timezone_name_is_captured_under_its_modern_name(string $reported, string $stored): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'timezone' => $reported,
        ]);

        $this->assertSame($stored, User::firstWhere('email', 'test@example.com')->timezone);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function oldTimezoneNames(): array
    {
        return [
            'US/Pacific' => ['US/Pacific', 'America/Los_Angeles'],
            'Asia/Calcutta' => ['Asia/Calcutta', 'Asia/Kolkata'],
            'Pacific/Truk' => ['Pacific/Truk', 'Pacific/Chuuk'],
        ];
    }

    /**
     * No region stands behind a fixed offset, so there is no modern name to
     * swap it for. PHP knows it, and that is enough to schedule by.
     */
    public function test_a_fixed_offset_zone_is_captured_as_it_is(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'timezone' => 'Etc/GMT+5',
        ]);

        $this->assertSame('Etc/GMT+5', User::firstWhere('email', 'test@example.com')->timezone);
    }

    /**
     * The zone is a hint, never a gate. A browser reporting something this PHP
     * build has never heard of must not cost someone their account — they fall
     * back to the app default exactly as they did before it was captured.
     */
    public function test_an_unknown_timezone_is_dropped_rather_than_blocking_registration(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'timezone' => 'Mars/Olympus_Mons',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertNull(User::firstWhere('email', 'test@example.com')->timezone);
    }

    /** A form that sends no zone at all — SSR before hydration, or no JS. */
    public function test_registering_without_a_timezone_still_works(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'timezone' => '',
        ]);

        $this->assertAuthenticated();
        $this->assertNull(User::firstWhere('email', 'test@example.com')->timezone);
    }

    /**
     * Registering must email a verification link. Laravel's
     * SendEmailVerificationNotification listener only fires when the user is an
     * instance of the MustVerifyEmail *contract* — the trait on the framework's
     * base user is not enough.
     */
    public function test_registering_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'test@example.com')->sole();

        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * The `verified` middleware on routes/web.php only bites when the user
     * implements the MustVerifyEmail contract; otherwise it waves everyone
     * through and the whole app is reachable unverified.
     */
    public function test_unverified_users_are_sent_to_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }
}
