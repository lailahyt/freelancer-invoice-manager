<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::factory()->create([
            'email' => 'jane@example.com',
            'password' => 'password123',
        ]);
    }

    public function test_the_login_page_shows_the_expected_content(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Sign in to your account')
            ->assertSeeText('Keep me signed in')
            ->assertSeeText('Try demo account')
            ->assertSeeText('Create an account')
            ->assertSee('name="_token"', false);
    }

    public function test_the_login_page_has_no_forgot_password_link(): void
    {
        $this->get(route('login'))
            ->assertDontSeeText('Forgot password')
            ->assertDontSee('password/reset', false);
    }

    public function test_a_logged_in_user_is_sent_to_the_dashboard_instead_of_the_login_page(): void
    {
        $this->actingAs($this->createUser())
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_a_user_can_log_in(): void
    {
        $user = $this->createUser();

        $this->post(route('login'), [
            'email' => 'jane@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_stores_a_remember_token(): void
    {
        $user = $this->createUser();

        $this->post(route('login'), [
            'email' => 'jane@example.com',
            'password' => 'password123',
            'remember' => 'on',
        ])->assertRedirect(route('dashboard'));

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $this->createUser();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'jane@example.com',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_fails_with_an_unknown_email(): void
    {
        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'nobody@example.com',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_fails_when_fields_are_missing(): void
    {
        $this->from(route('login'))
            ->post(route('login'), [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_too_many_failed_attempts(): void
    {
        $this->createUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login'), [
                'email' => 'jane@example.com',
                'password' => 'wrong-password',
            ]);
        }

        // Even the correct password is refused while the account is locked.
        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'jane@example.com',
                'password' => 'password123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email'),
        );
    }

    public function test_a_user_can_log_out(): void
    {
        $this->actingAs($this->createUser())
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_the_email_typed_by_the_visitor_is_escaped_in_the_page(): void
    {
        $payload = '"><script>alert(1)</script>';

        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), ['email' => $payload, 'password' => 'x'])
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
