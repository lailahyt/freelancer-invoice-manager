<?php

namespace Tests\Feature;

use Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_the_status_badge_always_shows_the_status_name(): void
    {
        $this->blade('<x-status-badge status="paid" />')
            ->assertSee('status-badge-paid', false)
            ->assertSeeText('Paid');

        $this->blade('<x-status-badge status="unpaid" />')
            ->assertSee('status-badge-unpaid', false)
            ->assertSeeText('Unpaid');

        $this->blade('<x-status-badge status="overdue" />')
            ->assertSee('status-badge-overdue', false)
            ->assertSeeText('Overdue');
    }

    public function test_the_stat_card_shows_the_value_and_label_and_escapes_them(): void
    {
        $this->blade('<x-stat-card label="Total Unpaid" value="$9,444.03" icon="document" />')
            ->assertSeeText('Total Unpaid')
            ->assertSeeText('$9,444.03');

        $this->blade('<x-stat-card label="Label" :value="$value" icon="document" />', ['value' => '<b>1</b>'])
            ->assertDontSee('<b>1</b>', false)
            ->assertSee('&lt;b&gt;1&lt;/b&gt;', false);
    }

    public function test_the_stat_card_keeps_the_final_value_in_data_value_only_when_given(): void
    {
        $this->blade('<x-stat-card label="Total Unpaid" value="$1,550.00" :cents="155000" icon="clock" />')
            ->assertSee('<p class="stat-value" data-value="155000">$1,550.00</p>', false);

        $this->blade('<x-stat-card label="Total Unpaid" value="$0.00" :cents="0" icon="clock" />')
            ->assertSee('data-value="0"', false);

        $this->blade('<x-stat-card label="Label" value="x" icon="document" />')
            ->assertDontSee('data-value', false);
    }

    public function test_the_icons_of_the_stat_cards_exist(): void
    {
        foreach (['clock', 'alert', 'check-circle'] as $name) {
            $this->blade('<x-icon name="' . $name . '" />')->assertSee('<svg', false)->assertSee('<path', false);
        }
    }

    public function test_the_card_shows_an_optional_title(): void
    {
        $this->blade('<x-card title="Recent Invoices">Body text</x-card>')
            ->assertSeeText('Recent Invoices')
            ->assertSeeText('Body text');

        $this->blade('<x-card>Only body</x-card>')
            ->assertDontSee('card-heading', false);
    }

    public function test_the_empty_state_shows_the_button_only_when_it_has_an_action(): void
    {
        $this->blade('<x-empty-state title="No invoices yet" message="Nothing here." />')
            ->assertSeeText('No invoices yet')
            ->assertDontSee('btn-primary', false);

        $this->blade('<x-empty-state title="No invoices yet" action-label="Create invoice" action-url="/invoices/create" />')
            ->assertSeeText('Create invoice')
            ->assertSee('href="/invoices/create"', false);
    }
}
