<?php

namespace Tests\Feature\Clients;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Acme Studio',
            'email' => 'billing@example.com',
            'company' => 'Acme Inc.',
            'address' => "1 Example Road\nSpringfield",
        ], $overrides);
    }

    public function test_guests_are_redirected_to_the_login_page_on_every_client_route(): void
    {
        $client = Client::factory()->create();

        $this->get(route('clients.index'))->assertRedirect(route('login'));
        $this->get(route('clients.create'))->assertRedirect(route('login'));
        $this->post(route('clients.store'), $this->validData())->assertRedirect(route('login'));
        $this->get(route('clients.edit', $client))->assertRedirect(route('login'));
        $this->put(route('clients.update', $client), $this->validData())->assertRedirect(route('login'));
        $this->delete(route('clients.destroy', $client))->assertRedirect(route('login'));

        $this->assertDatabaseCount('clients', 1);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => $client->name]);
    }

    // ---- List ----

    public function test_the_list_shows_an_empty_state_with_an_add_button(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('clients.index'))
            ->assertOk()
            ->assertSeeText('No clients yet')
            ->assertSeeText('Add client')
            ->getContent();

        // One primary button only: the one inside the empty state.
        $this->assertSame(1, substr_count($html, 'href="' . route('clients.create') . '"'));
        $this->assertStringNotContainsString('<table', $html);
    }

    public function test_the_list_shows_the_columns_and_the_invoice_count_of_each_client(): void
    {
        $user = User::factory()->create();
        $acme = Client::factory()->for($user)->create(['name' => 'Acme Studio', 'company' => 'Acme Inc.', 'email' => 'acme@example.com']);
        Client::factory()->for($user)->create(['name' => 'Beta Works']);
        Invoice::factory()->count(3)->create(['user_id' => $user->id, 'client_id' => $acme->id]);

        $html = $this->actingAs($user)->get(route('clients.index'))->assertOk()->getContent();

        foreach (['Name', 'Company', 'Email', 'Invoices'] as $heading) {
            $this->assertStringContainsString('>' . $heading . '</th>', $html);
        }

        $this->assertStringContainsString('Acme Inc.', $html);
        $this->assertStringContainsString('acme@example.com', $html);
        $this->assertMatchesRegularExpression('#Acme Studio.*?<td class="num">\s*3\s*</td>#s', $html);
        $this->assertMatchesRegularExpression('#Beta Works.*?<td class="num">\s*0\s*</td>#s', $html);
        $this->assertStringContainsString('href="' . route('clients.edit', $acme) . '"', $html);
    }

    public function test_the_company_column_is_hidden_on_phones(): void
    {
        $user = User::factory()->create();
        Client::factory()->for($user)->create(['company' => 'Acme Inc.']);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertSee('<th scope="col" class="d-none d-lg-table-cell">Company</th>', false)
            ->assertSee('<td class="d-none d-lg-table-cell">Acme Inc.</td>', false);
    }

    public function test_clients_are_listed_in_alphabetical_order(): void
    {
        $user = User::factory()->create();
        Client::factory()->for($user)->create(['name' => 'Zed Corp']);
        Client::factory()->for($user)->create(['name' => 'Alpha Ltd']);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertSeeInOrder(['Alpha Ltd', 'Zed Corp']);
    }

    public function test_the_list_shows_ten_clients_per_page(): void
    {
        $user = User::factory()->create();
        Client::factory()
            ->count(12)
            ->for($user)
            ->state(new Sequence(fn(Sequence $sequence) => [
                'name' => 'Client ' . str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT),
            ]))
            ->create();

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertSeeText('Client 01')
            ->assertSeeText('Client 10')
            ->assertDontSeeText('Client 11')
            ->assertSee('page=2', false);

        $this->actingAs($user)
            ->get(route('clients.index', ['page' => 2]))
            ->assertSeeText('Client 11')
            ->assertSeeText('Client 12')
            ->assertDontSeeText('Client 01');
    }

    public function test_a_page_past_the_end_redirects_to_the_last_page(): void
    {
        $user = User::factory()->create();
        Client::factory()->count(12)->for($user)->create();

        $this->actingAs($user)
            ->get(route('clients.index', ['page' => 9]))
            ->assertRedirect(route('clients.index', ['page' => 2]));
    }

    public function test_the_list_has_a_confirmation_modal_that_names_the_client_and_escapes_it(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => '<b>Evil</b> Corp']);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertSee('id="delete-client-' . $client->id . '"', false)
            ->assertSee('data-bs-target="#delete-client-' . $client->id . '"', false)
            ->assertSee('action="' . route('clients.destroy', $client) . '"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSeeText('Delete client?')
            ->assertSee('<strong>&lt;b&gt;Evil&lt;/b&gt; Corp</strong>', false)
            ->assertDontSee('<b>Evil</b>', false);
    }

    // ---- Create ----

    public function test_the_add_page_shows_the_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('clients.create'))
            ->assertOk()
            ->assertSee('<h1 class="app-topbar-title">Add client</h1>', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="company"', false)
            ->assertSee('name="address"', false)
            ->assertSee('data-prevent-double-submit', false);
    }

    public function test_a_user_can_add_a_client(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('clients.store'), $this->validData())
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Client added.');

        $this->assertDatabaseHas('clients', [
            'user_id' => $user->id,
            'name' => 'Acme Studio',
            'email' => 'billing@example.com',
            'company' => 'Acme Inc.',
        ]);
    }

    public function test_email_company_and_address_are_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('clients.store'), ['name' => 'Only Name', 'email' => '', 'company' => '', 'address' => ''])
            ->assertRedirect(route('clients.index'));

        $client = Client::where('name', 'Only Name')->firstOrFail();

        $this->assertNull($client->email);
        $this->assertNull($client->company);
        $this->assertNull($client->address);
    }

    public function test_the_owner_cannot_be_chosen_from_the_form(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('clients.store'), $this->validData(['user_id' => $other->id]));

        $client = Client::where('name', 'Acme Studio')->firstOrFail();

        $this->assertSame($user->id, $client->user_id);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidClientData(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 121)], 'name'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'email too long' => [['email' => str_repeat('a', 250) . '@example.com'], 'email'],
            'company too long' => [['company' => str_repeat('a', 121)], 'company'],
            'address too long' => [['address' => str_repeat('a', 501)], 'address'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidClientData')]
    public function test_adding_a_client_fails_with_invalid_data(array $overrides, string $errorField): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('clients.create'))
            ->post(route('clients.store'), $this->validData($overrides))
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors($errorField);

        $this->assertDatabaseCount('clients', 0);
    }

    public function test_typed_values_are_kept_when_validation_fails(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->from(route('clients.create'))
            ->post(route('clients.store'), $this->validData(['email' => 'not-an-email']))
            ->assertSee('value="Acme Studio"', false)
            ->assertSee('value="not-an-email"', false);
    }

    // ---- Edit and update ----

    public function test_the_edit_page_shows_the_current_values_escaped(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create([
            'name' => 'Acme "Studio"',
            'address' => '<script>alert(1)</script>',
        ]);

        $this->actingAs($user)
            ->get(route('clients.edit', $client))
            ->assertOk()
            ->assertSee('<h1 class="app-topbar-title">Edit client</h1>', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Acme &quot;Studio&quot;"', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_a_user_can_update_a_client(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Old Name']);

        $this->actingAs($user)
            ->put(route('clients.update', $client), $this->validData(['name' => 'New Name']))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Client updated.');

        $this->assertSame('New Name', $client->fresh()->name);
        $this->assertSame('billing@example.com', $client->fresh()->email);
    }

    public function test_updating_cannot_move_the_client_to_another_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $client = Client::factory()->for($user)->create();

        $this->actingAs($user)->put(route('clients.update', $client), $this->validData(['user_id' => $other->id]));

        $this->assertSame($user->id, $client->fresh()->user_id);
    }

    public function test_updating_a_client_fails_with_invalid_data(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Keep Me']);

        $this->actingAs($user)
            ->from(route('clients.edit', $client))
            ->put(route('clients.update', $client), $this->validData(['name' => '']))
            ->assertRedirect(route('clients.edit', $client))
            ->assertSessionHasErrors('name');

        $this->assertSame('Keep Me', $client->fresh()->name);
    }

    // ---- Delete ----

    public function test_a_user_can_delete_a_client_without_invoices(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Client deleted.');

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_a_client_with_invoices_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Acme Studio']);
        Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

        $this->actingAs($user)
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('error', '"Acme Studio" has invoices and cannot be deleted.')
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_the_error_alert_is_shown_after_a_blocked_delete(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create(['name' => 'Acme Studio']);
        Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

        $this->actingAs($user)
            ->followingRedirects()
            ->delete(route('clients.destroy', $client))
            ->assertSee('role="alert"', false)
            ->assertSeeText('"Acme Studio" has invoices and cannot be deleted.');
    }

    public function test_the_database_also_refuses_to_delete_a_client_with_invoices(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->for($user)->create();
        Invoice::factory()->create(['user_id' => $user->id, 'client_id' => $client->id]);

        $this->expectException(QueryException::class);

        // This skips the controller on purpose: only the foreign key is left to stop it.
        $client->delete();
    }

    public function test_deleting_the_last_client_of_a_page_keeps_the_user_on_a_valid_page(): void
    {
        $user = User::factory()->create();
        $clients = Client::factory()->count(11)->for($user)->create();

        $this->actingAs($user)
            ->get(route('clients.index', ['page' => 2]))
            ->assertOk();

        $this->actingAs($user)->delete(route('clients.destroy', $clients->last()));

        $this->actingAs($user)
            ->get(route('clients.index', ['page' => 2]))
            ->assertRedirect(route('clients.index', ['page' => 1]));
    }
}
