<?php

namespace Tests\Feature\Clients;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ClientAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private User $userB;

    private Client $clientOfB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create();
        $this->userB = User::factory()->create();
        $this->clientOfB = Client::factory()->for($this->userB)->create([
            'name' => 'Secret Client of B',
            'email' => 'secret@example.com',
        ]);
    }

    public function test_the_list_only_shows_the_clients_of_the_logged_in_user(): void
    {
        Client::factory()->for($this->userA)->create(['name' => 'Client of A']);

        $this->actingAs($this->userA)
            ->get(route('clients.index'))
            ->assertSeeText('Client of A')
            ->assertDontSeeText('Secret Client of B')
            ->assertDontSee('secret@example.com');
    }

    public function test_the_invoice_count_only_counts_invoices_of_that_client(): void
    {
        Client::factory()->for($this->userA)->create(['name' => 'Client of A']);
        Invoice::factory()->count(2)->create(['user_id' => $this->userB->id, 'client_id' => $this->clientOfB->id]);

        $html = $this->actingAs($this->userA)->get(route('clients.index'))->getContent();

        $this->assertMatchesRegularExpression('#Client of A.*?<td class="num">\s*0\s*</td>#s', $html);
    }

    public function test_a_user_cannot_open_the_edit_page_of_another_users_client(): void
    {
        $this->actingAs($this->userA)
            ->get(route('clients.edit', $this->clientOfB))
            ->assertForbidden()
            ->assertDontSee('Secret Client of B')
            ->assertDontSee('secret@example.com');
    }

    public function test_a_user_cannot_update_another_users_client(): void
    {
        $this->actingAs($this->userA)
            ->put(route('clients.update', $this->clientOfB), ['name' => 'Hijacked'])
            ->assertForbidden();

        $this->assertSame('Secret Client of B', $this->clientOfB->fresh()->name);
        $this->assertSame($this->userB->id, $this->clientOfB->fresh()->user_id);
    }

    public function test_a_user_cannot_take_over_another_users_client_by_sending_their_own_id(): void
    {
        $this->actingAs($this->userA)
            ->put(route('clients.update', $this->clientOfB), ['name' => 'Hijacked', 'user_id' => $this->userA->id])
            ->assertForbidden();

        $this->assertSame($this->userB->id, $this->clientOfB->fresh()->user_id);
    }

    public function test_a_user_cannot_delete_another_users_client(): void
    {
        $this->actingAs($this->userA)
            ->delete(route('clients.destroy', $this->clientOfB))
            ->assertForbidden();

        $this->assertDatabaseHas('clients', ['id' => $this->clientOfB->id]);
    }

    public function test_deleting_another_users_client_with_invoices_is_forbidden_not_explained(): void
    {
        Invoice::factory()->create(['user_id' => $this->userB->id, 'client_id' => $this->clientOfB->id]);

        $this->actingAs($this->userA)
            ->delete(route('clients.destroy', $this->clientOfB))
            ->assertForbidden()
            ->assertSessionMissing('error');
    }

    public function test_the_owner_can_still_use_their_own_client(): void
    {
        $this->actingAs($this->userB)
            ->get(route('clients.edit', $this->clientOfB))
            ->assertOk();

        $this->actingAs($this->userB)
            ->put(route('clients.update', $this->clientOfB), ['name' => 'Renamed by owner'])
            ->assertRedirect(route('clients.index'));

        $this->assertSame('Renamed by owner', $this->clientOfB->fresh()->name);
    }

    public function test_a_client_that_does_not_exist_gives_not_found(): void
    {
        $this->actingAs($this->userA)->get(route('clients.edit', 999999))->assertNotFound();
        $this->actingAs($this->userA)->delete(route('clients.destroy', 999999))->assertNotFound();
    }

    public function test_the_policy_allows_only_the_owner_to_update_and_delete(): void
    {
        $this->assertTrue(Gate::forUser($this->userB)->allows('update', $this->clientOfB));
        $this->assertTrue(Gate::forUser($this->userB)->allows('delete', $this->clientOfB));

        $this->assertFalse(Gate::forUser($this->userA)->allows('update', $this->clientOfB));
        $this->assertFalse(Gate::forUser($this->userA)->allows('delete', $this->clientOfB));

        $this->assertTrue(Gate::forUser($this->userA)->allows('viewAny', Client::class));
        $this->assertTrue(Gate::forUser($this->userA)->allows('create', Client::class));
    }
}
