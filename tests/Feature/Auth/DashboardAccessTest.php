<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_dashboard_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_a_logged_in_user_sees_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jane Freelancer']))
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeText('Welcome back, Jane Freelancer')
            ->assertSeeText('Recent Invoices')
            ->assertSee('action="' . route('logout') . '"', false);
    }

    public function test_the_home_address_redirects_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_logging_out_requires_a_logged_in_user(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}
