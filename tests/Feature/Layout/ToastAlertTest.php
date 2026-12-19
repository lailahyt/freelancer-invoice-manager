<?php

namespace Tests\Feature\Layout;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToastAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_success_message_is_a_floating_toast_with_icon_title_and_close_button(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Client added.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-alert-auto-dismiss', false)
            ->assertSee('data-alert-close', false)
            ->assertSeeText('Success')
            ->assertSeeText('Client added.')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'class="toast-region"'));
        $this->assertSame(1, substr_count($html, 'data-alert '), 'Only one toast is shown.');
    }

    public function test_an_error_message_is_a_toast_that_stays_until_it_is_closed(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => 'Something failed'])
            ->get(route('dashboard'))
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="alert"', false)
            ->assertDontSee('data-alert-auto-dismiss', false)
            ->assertSee('data-alert-close', false)
            ->assertSeeText('Something went wrong')
            ->assertSeeText('Something failed');
    }

    public function test_no_toast_is_rendered_without_a_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertDontSee('toast-region', false)
            ->assertDontSee('data-alert', false);
    }

    public function test_the_toast_floats_outside_of_the_page_content(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Saved it'])
            ->get(route('dashboard'))
            ->getContent();

        // It comes before the page content, so it does not push the content down.
        $this->assertLessThan(strpos($html, '<main class="app-content">'), strpos($html, 'class="toast-region"'));
    }

    public function test_the_toast_message_is_escaped(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['success' => '<img src=x onerror=alert(1)>'])
            ->get(route('dashboard'))
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_the_login_page_shows_an_error_as_a_toast(): void
    {
        $this->withSession(['error' => 'The demo account is not available right now.'])
            ->get(route('login'))
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="alert"', false)
            ->assertSeeText('The demo account is not available right now.');
    }

    public function test_the_login_page_shows_a_status_message_as_a_success_toast(): void
    {
        // A separate test: withSession() keeps its values for the next request of the same test.
        $this->withSession(['status' => 'Welcome!'])
            ->get(route('login'))
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-alert-auto-dismiss', false)
            ->assertSeeText('Welcome!');
    }

    public function test_adding_a_client_shows_the_success_toast_on_the_next_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post(route('clients.store'), ['name' => 'Acme Studio', 'email' => 'acme@example.com'])
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="status"', false)
            ->assertSeeText('Client added.');
    }

    public function test_a_blocked_client_delete_shows_the_error_toast(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Acme Studio']);
        Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

        $this->actingAs($user)
            ->followingRedirects()
            ->delete(route('clients.destroy', $client))
            ->assertSee('class="toast-region"', false)
            ->assertSee('role="alert"', false)
            ->assertSeeText('"Acme Studio" has invoices and cannot be deleted.');
    }

    public function test_marking_an_invoice_as_paid_shows_the_success_toast(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->followingRedirects()
            ->post(route('invoices.mark-paid', $invoice))
            ->assertSee('class="toast-region"', false)
            ->assertSeeText("Invoice {$invoice->number} marked as paid.");
    }
}