<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_logs_in_as_the_demo_account(): void
    {
        $this->seed(DemoSeeder::class);

        $demoUser = User::where('is_demo', true)->firstOrFail();

        $this->post(route('demo.login'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($demoUser);
        $this->assertSame('demo@example.com', $demoUser->email);
    }

    public function test_demo_login_shows_an_error_when_there_is_no_demo_account(): void
    {
        // A normal account must never be used as a stand-in for the demo account.
        User::factory()->create();

        $this->from(route('login'))
            ->post(route('demo.login'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->get(route('login'))
            ->assertSeeText('The demo account is not available right now.');
    }

    public function test_demo_login_only_accepts_post_requests(): void
    {
        $this->get('/demo-login')->assertStatus(405);
    }

    public function test_the_demo_account_can_also_log_in_with_its_credentials(): void
    {
        $this->seed(DemoSeeder::class);

        $this->post(route('login'), [
            'email' => 'demo@example.com',
            'password' => 'demo12345',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
