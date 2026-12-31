<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }

    /**
     * The Back button replays a page from the browser's own history, without
     * asking the server. Encrypting it, and dropping the key on the way out, is
     * what keeps the last private page from being shown after logging out.
     */
    public function test_logging_out_makes_the_browser_history_unreadable(): void
    {
        $user = User::factory()->create();

        $dashboard = $this->actingAs($user)->get(route('dashboard'))->assertOk()->inertiaPage();
        $this->assertTrue($dashboard['encryptHistory'] ?? false);
        $this->assertArrayNotHasKey('clearHistory', $dashboard);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertTrue($this->get(route('home'))->inertiaPage()['clearHistory'] ?? false);
    }

    public function test_a_rate_limited_login_form_is_told_how_long_to_wait(): void
    {
        $user = User::factory()->create();
        $attempt = fn () => $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ], ['X-Inertia' => 'true']);

        $this->freezeTime();

        foreach (range(1, 5) as $try) {
            $attempt()->assertSessionHasErrors('email');
        }

        $attempt()
            ->assertRedirect(route('login'))
            ->assertInertiaFlash('toast', [
                'type' => 'error',
                'message' => 'Too many tries. Wait 60 seconds, then try again.',
            ]);
    }
}
