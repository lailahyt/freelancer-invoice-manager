<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function protectedPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'invoices' => ['/invoices'],
            'clients' => ['/clients'],
            'settings' => ['/settings'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('protectedPages')]
    public function test_guests_are_redirected_to_the_login_page(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_the_placeholder_pages_show_an_empty_state(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')->assertOk()->assertSeeText('Dashboard coming soon');
        $this->get('/invoices')->assertOk()->assertSeeText('No invoices yet');
        $this->get('/clients')->assertOk()->assertSeeText('No clients yet');
    }

    public function test_the_page_title_is_shown_in_the_top_bar(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/invoices')
            ->assertSee('<h1 class="app-topbar-title">Invoices</h1>', false);
    }

    public function test_every_menu_item_is_in_the_sidebar_and_in_the_bottom_menu(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/dashboard')->getContent();

        foreach (['dashboard', 'invoices.index', 'clients.index', 'settings.edit'] as $routeName) {
            $this->assertSame(
                2,
                substr_count($html, 'href="' . route($routeName) . '"'),
                "The link to {$routeName} should be in the sidebar and in the bottom menu.",
            );
        }

        $this->assertStringContainsString('Business Settings', $html);
        $this->assertStringContainsString('bottom-nav', $html);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function activeMenuCases(): array
    {
        return [
            'dashboard' => ['/dashboard', 'dashboard'],
            'invoices' => ['/invoices', 'invoices.index'],
            'clients' => ['/clients', 'clients.index'],
            'settings' => ['/settings', 'settings.edit'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('activeMenuCases')]
    public function test_only_the_menu_item_of_the_current_page_is_active(string $url, string $activeRoute): void
    {
        $html = $this->actingAs(User::factory()->create())->get($url)->getContent();

        $this->assertSame(2, substr_count($html, 'aria-current="page"'));

        foreach (['dashboard', 'invoices.index', 'clients.index', 'settings.edit'] as $routeName) {
            $isActive = preg_match(
                '#<a href="' . preg_quote(route($routeName), '#') . '"[^>]*aria-current="page"#',
                $html,
            ) === 1;

            $this->assertSame($routeName === $activeRoute, $isActive, "Wrong active state for {$routeName} on {$url}.");
        }
    }

    public function test_the_sidebar_shows_the_user_name_email_and_initials(): void
    {
        $user = User::factory()->create(['name' => 'jane freelancer', 'email' => 'jane@example.com']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSeeText('jane freelancer')
            ->assertSeeText('jane@example.com')
            ->assertSee('<span class="sidebar-avatar" aria-hidden="true">JF</span>', false);
    }

    public function test_the_sidebar_prefers_the_business_name(): void
    {
        $user = User::factory()->create(['name' => 'Jane Freelancer']);
        $user->business_name = 'Studio Nova';
        $user->save();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertSeeText('Studio Nova')
            ->assertSee('<span class="sidebar-avatar" aria-hidden="true">SN</span>', false);
    }

    public function test_the_sidebar_escapes_the_business_name(): void
    {
        $user = User::factory()->create();
        $user->business_name = '<script>alert(1)</script>';
        $user->save();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_the_sidebar_has_a_logout_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertSee('action="' . route('logout') . '"', false);
    }

    public function test_a_success_message_is_shown_as_a_status_alert_that_closes_by_itself(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Saved it'])
            ->get('/dashboard')
            ->assertSee('role="status"', false)
            ->assertSee('data-alert-auto-dismiss', false)
            ->assertSeeText('Saved it');
    }

    public function test_an_error_message_stays_until_it_is_closed(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => 'Something failed'])
            ->get('/dashboard')
            ->assertSee('role="alert"', false)
            ->assertDontSee('data-alert-auto-dismiss', false)
            ->assertSee('data-alert-close', false)
            ->assertSeeText('Something failed');
    }

    public function test_only_one_alert_is_shown_and_the_error_wins(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->withSession(['success' => 'Good news', 'error' => 'Bad news'])
            ->get('/dashboard')
            ->getContent();

        $this->assertStringContainsString('Bad news', $html);
        $this->assertStringNotContainsString('Good news', $html);
    }

    public function test_flash_messages_are_escaped(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => '<b>bold</b>'])
            ->get('/dashboard')
            ->assertDontSee('<b>bold</b>', false)
            ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false);
    }
}
