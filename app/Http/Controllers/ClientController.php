<?php

namespace App\Http\Controllers;

use App\Http\Requests\Clients\StoreClientRequest;
use App\Http\Requests\Clients\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * List the logged-in user's clients, 10 per page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', Client::class);

        $clients = $request->user()
            ->clients()
            ->withCount('invoices')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10);

        // After deleting the last client of a page, go back to the last page that still exists.
        if ($clients->isEmpty() && $clients->currentPage() > 1) {
            return redirect()->route('clients.index', ['page' => $clients->lastPage()]);
        }

        return view('clients.index', ['clients' => $clients]);
    }

    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('clients.create', ['client' => new Client()]);
    }

    /**
     * The new client is created through the user's relation, so user_id is always the
     * logged-in user, whatever the form sends.
     */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        $request->user()->clients()->create($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client added.');
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.edit', ['client' => $client]);
    }

    /**
     * UpdateClientRequest checks with ClientPolicy that the client belongs to the user.
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client updated.');
    }

    /**
     * A client that has invoices cannot be deleted. The check below gives a friendly
     * message. The foreign key (restrict) in the database is the second safety net.
     */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $blocked = redirect()
            ->route('clients.index')
            ->with('error', "\"{$client->name}\" has invoices and cannot be deleted.");

        if ($client->invoices()->exists()) {
            return $blocked;
        }

        try {
            $client->delete();
        } catch (QueryException $exception) {
            // SQLSTATE 23000: an invoice was added at the same moment and the database refused.
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            return $blocked;
        }

        return redirect()
            ->route('clients.index')
            ->with('success', 'Client deleted.');
    }
}
