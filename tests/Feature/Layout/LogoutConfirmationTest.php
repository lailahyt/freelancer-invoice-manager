<?php

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_after_login_has_the_logout_confirmation_modal(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['dashboard', 'invoices.index', 'clients.index', 'settings.edit'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('id="logout-confirm"', false)
                ->assertSeeText('Log out?')
                ->assertSeeText('You will need to sign in again to use your account.')
                ->assertSeeText('Cancel');
        }
    }

    public function test_the_modal_holds_the_one_logout_form_with_a_csrf_token(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('dashboard'))->getContent();

        $this->assertSame(1, substr_count($html, 'action="' . route('logout') . '"'));

        preg_match('#<div class="modal fade" id="logout-confirm".*?</form>#s', $html, $modal);

        $this->assertNotEmpty($modal, 'The logout modal was not found.');
        $this->assertStringContainsString('action="' . route('logout') . '"', $modal[0]);
        $this->assertStringContainsString('method="POST"', $modal[0]);
        $this->assertStringContainsString('name="_token"', $modal[0]);
        $this->assertStringContainsString('data-prevent-double-submit', $modal[0]);
        $this->assertStringContainsString('data-bs-dismiss="modal"', $modal[0]);
        $this->assertStringContainsString('>Log out</button>', $modal[0]);
    }

    public function test_the_sidebar_logout_button_only_opens_the_modal(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('dashboard'))->getContent();

        preg_match('#<div class="sidebar-logout">(.*?)</div>#s', $html, $sidebar);

        $this->assertNotEmpty($sidebar, 'The sidebar logout was not found.');
        $this->assertStringContainsString('type="button"', $sidebar[1]);
        $this->assertStringContainsString('data-bs-toggle="modal"', $sidebar[1]);
        $this->assertStringContainsString('data-bs-target="#logout-confirm"', $sidebar[1]);
        $this->assertStringNotContainsString('type="submit"', $sidebar[1]);
        $this->assertStringNotContainsString('<form', $sidebar[1]);
    }

    public function test_the_settings_logout_button_for_phones_opens_the_same_modal(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('settings.edit'))->getContent();

        preg_match('#<div class="settings-logout">(.*?)</div>#s', $html, $block);

        $this->assertNotEmpty($block, 'The settings logout was not found.');
        $this->assertStringContainsString('data-bs-target="#logout-confirm"', $block[1]);
        $this->assertStringContainsString('type="button"', $block[1]);
        $this->assertStringNotContainsString('<form', $block[1]);

        // Still only one logout form on the page: the one in the modal.
        $this->assertSame(1, substr_count($html, 'action="' . route('logout') . '"'));
    }

    public function test_the_login_page_does_not_have_the_logout_modal(): void
    {
        $this->get(route('login'))->assertDontSee('logout-confirm', false);
    }

    public function test_confirming_the_modal_logs_the_user_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
