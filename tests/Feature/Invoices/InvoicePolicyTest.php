<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class InvoicePolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private Invoice $unpaid;

    private Invoice $paid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $client = Client::factory()->for($this->owner)->create();

        $this->unpaid = Invoice::factory()->create(['user_id' => $this->owner->id, 'client_id' => $client->id]);
        $this->paid = Invoice::factory()->paid()->create(['user_id' => $this->owner->id, 'client_id' => $client->id]);
    }

    public function test_any_logged_in_user_can_list_and_create(): void
    {
        $this->assertTrue(Gate::forUser($this->other)->allows('viewAny', Invoice::class));
        $this->assertTrue(Gate::forUser($this->other)->allows('create', Invoice::class));
    }

    public function test_only_the_owner_can_view(): void
    {
        $this->assertTrue(Gate::forUser($this->owner)->allows('view', $this->unpaid));
        $this->assertTrue(Gate::forUser($this->owner)->allows('view', $this->paid));
        $this->assertFalse(Gate::forUser($this->other)->allows('view', $this->unpaid));
        $this->assertFalse(Gate::forUser($this->other)->allows('view', $this->paid));
    }

    public function test_the_owner_can_change_and_delete_an_unpaid_invoice(): void
    {
        $this->assertTrue(Gate::forUser($this->owner)->allows('update', $this->unpaid));
        $this->assertTrue(Gate::forUser($this->owner)->allows('delete', $this->unpaid));
    }

    public function test_nobody_can_change_or_delete_a_paid_invoice(): void
    {
        $this->assertFalse(Gate::forUser($this->owner)->allows('update', $this->paid));
        $this->assertFalse(Gate::forUser($this->owner)->allows('delete', $this->paid));
        $this->assertFalse(Gate::forUser($this->other)->allows('update', $this->paid));
        $this->assertFalse(Gate::forUser($this->other)->allows('delete', $this->paid));

        $this->assertSame('Paid invoices cannot be changed.', Gate::forUser($this->owner)->inspect('update', $this->paid)->message());
        $this->assertSame('Paid invoices cannot be deleted.', Gate::forUser($this->owner)->inspect('delete', $this->paid)->message());
    }

    public function test_another_user_cannot_change_or_delete_an_unpaid_invoice(): void
    {
        $this->assertFalse(Gate::forUser($this->other)->allows('update', $this->unpaid));
        $this->assertFalse(Gate::forUser($this->other)->allows('delete', $this->unpaid));
    }
}
