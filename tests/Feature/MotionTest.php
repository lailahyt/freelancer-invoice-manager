<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Markup and stylesheet rules of docs/MOTION.md that can be checked without a browser.
 * The movement itself is checked by hand (see the manual checks of Stage 10A).
 */
class MotionTest extends TestCase
{
    use RefreshDatabase;

    // ---- Login illustration ----

    public function test_the_login_illustration_has_the_four_ambient_groups_and_a_still_desk(): void
    {
        $html = $this->get(route('login'))->assertOk()->getContent();

        foreach (['desk-scene', 'plant-left', 'plant-right', 'coin', 'invoice-paper'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="' . $id . '"'), $id);
        }

        // The entrance sits on a wrapper, so it never fights with the ambient motion on the group itself.
        $this->assertSame(3, substr_count($html, 'class="ill-enter ill-enter-'));
        $this->assertStringContainsString('<g id="desk-scene" class="ill-enter">', $html);
        $this->assertStringNotContainsString('<g id="plant-left" class', $html);
    }

    public function test_the_pause_button_is_a_labelled_toggle_outside_the_hidden_picture(): void
    {
        foreach ([route('login'), route('register')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('aria-pressed="false" aria-label="Pause animation" data-ill-pause', $html);
            // The panel itself is not hidden from screen readers, only the picture is.
            $this->assertStringNotContainsString('<aside class="auth-panel" aria-hidden="true">', $html);
            $this->assertStringContainsString('<svg viewBox="0 80 480 270" xmlns="http://www.w3.org/2000/svg" focusable="false" aria-hidden="true">', $html);
        }
    }

    // ---- Status badge ----

    public function test_the_badge_is_marked_as_updated_only_after_mark_as_paid_and_not_on_a_reload(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create([
            'user_id' => $user->id,
            'client_id' => Client::factory()->for($user)->create()->id,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $this->actingAs($user)->post(route('invoices.mark-paid', $invoice));

        $this->actingAs($user)
            ->get(route('invoices.show', $invoice))
            ->assertSee('status-badge status-badge-paid is-updated', false);

        // The flash value is gone after one request.
        $this->actingAs($user)
            ->get(route('invoices.show', $invoice))
            ->assertDontSee('is-updated', false);
    }

    public function test_the_badge_is_not_marked_for_another_invoice(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create([
            'user_id' => $user->id,
            'client_id' => Client::factory()->for($user)->create()->id,
        ]);

        $this->actingAs($user)
            ->withSession(['badge_updated' => $invoice->id + 1])
            ->get(route('invoices.show', $invoice))
            ->assertDontSee('is-updated', false);
    }

    public function test_the_badge_component_only_gets_the_class_when_asked(): void
    {
        $this->blade('<x-status-badge status="paid" />')->assertDontSee('is-updated', false);
        $this->blade('<x-status-badge status="paid" :updated="true" />')->assertSee('status-badge-paid is-updated', false);
    }

    // ---- Loading buttons and dashboard ----

    public function test_the_save_buttons_and_the_pdf_link_have_a_loading_label(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        $invoice = Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

        $this->actingAs($user)->get(route('invoices.create'))
            ->assertSee('class="btn btn-primary" data-loading-label="Saving…">Save</button>', false);
        $this->actingAs($user)->get(route('clients.create'))
            ->assertSee('data-loading-label="Saving…"', false);
        $this->actingAs($user)->get(route('settings.edit'))
            ->assertSee('data-loading-label="Saving…"', false);
        $this->actingAs($user)->get(route('invoices.show', $invoice))
            ->assertSee('data-loading-link', false);
    }

    public function test_the_dashboard_cards_keep_the_final_amount_in_the_page_and_the_table_card_has_its_hook(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString("sessionStorage.getItem('dashboard-seen')", $html);
        $this->assertStringContainsString('dashboard-table-card', $html);
        $this->assertMatchesRegularExpression('#<p class="stat-value" data-value="0">\$0\.00</p>#', $html);
    }

    // ---- Stylesheet rules ----

    public function test_no_stylesheet_uses_transition_all_and_will_change_stays_on_the_four_illustration_groups(): void
    {
        $files = glob(resource_path('css/*.css'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            // Comments may talk about the rule, so only the real CSS is checked.
            $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents($file));

            $this->assertDoesNotMatchRegularExpression('/transition\s*:\s*all\b/i', $css, basename($file));
            $this->assertDoesNotMatchRegularExpression('/transition-property\s*:\s*all\b/i', $css, basename($file));

            if (basename($file) !== 'motion.css') {
                $this->assertStringNotContainsString('will-change', $css, basename($file));
            }
        }

        $motion = file_get_contents(resource_path('css/motion.css'));

        $this->assertSame(1, substr_count($motion, 'will-change:'));
        $this->assertMatchesRegularExpression(
            '/#plant-left,\s*#plant-right,\s*#coin,\s*#invoice-paper\s*\{[^}]*will-change: transform;/s',
            $motion,
        );
    }

    public function test_the_motion_stylesheet_uses_tokens_and_respects_reduced_motion(): void
    {
        $motion = file_get_contents(resource_path('css/motion.css'));

        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $motion);
        $this->assertStringContainsString('@media (prefers-reduced-motion: no-preference)', $motion);

        // No duration is written as a number: every time comes from a token (the reduced-motion rule is the one exception).
        $withoutComments = preg_replace('#/\*.*?\*/#s', '', $motion);
        $withoutReduced = preg_replace('/@media \(prefers-reduced-motion: reduce\).*$/s', '', $withoutComments);
        $this->assertDoesNotMatchRegularExpression('/\b\d+(\.\d+)?m?s\b/', $withoutReduced);

        // Every motion token that the stage uses exists.
        $tokens = file_get_contents(resource_path('css/tokens.css'));
        preg_match_all('/var\((--(?:motion|ease|distance|scale|stagger)-[a-z-]+)\)/', $motion, $used);

        foreach (array_unique($used[1]) as $name) {
            $this->assertStringContainsString($name . ':', $tokens, $name);
        }
    }
}
