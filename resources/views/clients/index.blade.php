@extends('layouts.app')

@section('title', 'Clients')

@section('content')
    @if ($clients->total() === 0)
        <x-card>
            <x-empty-state title="No clients yet" message="Add your first client to start creating invoices."
                action-label="Add client" :action-url="route('clients.create')" />
        </x-card>
    @else
        <div class="page-actions">
            <a href="{{ route('clients.create') }}" class="btn btn-primary">Add client</a>
        </div>

        <x-card class="card-flush">
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col" class="d-none d-lg-table-cell">Company</th>
                            <th scope="col" class="d-none d-lg-table-cell">Email</th>
                            <th scope="col" class="num">Invoices</th>
                            <th scope="col" class="col-actions"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clients as $client)
                            <tr>
                                <td>
                                    {{ $client->name }}
                                    {{-- On phones the Email column is hidden, so the email is shown under the name. --}}
                                    @if ($client->email)
                                        <span class="cell-sub d-lg-none">{{ $client->email }}</span>
                                    @endif
                                </td>
                                <td class="d-none d-lg-table-cell">{{ $client->company ?: '—' }}</td>
                                <td class="d-none d-lg-table-cell">{{ $client->email ?: '—' }}</td>
                                <td class="num">{{ $client->invoices_count }}</td>
                                <td class="col-actions">
                                    <div class="row-actions">
                                        <a href="{{ route('clients.edit', $client) }}"
                                            class="btn btn-outline-primary btn-sm row-action"
                                            aria-label="Edit {{ $client->name }}">Edit</a>

                                        <button type="button" class="btn btn-outline-primary btn-sm row-action"
                                            data-bs-toggle="modal" data-bs-target="#delete-client-{{ $client->id }}"
                                            aria-label="Delete {{ $client->name }}">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        {{ $clients->links() }}

        {{-- One confirmation modal for each client on this page. --}}
        @foreach ($clients as $client)
            <div class="modal fade" id="delete-client-{{ $client->id }}" tabindex="-1"
                aria-labelledby="delete-client-{{ $client->id }}-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('clients.destroy', $client) }}" data-prevent-double-submit>
                            @csrf
                            @method('DELETE')

                            <div class="modal-header">
                                <h2 class="modal-title h3" id="delete-client-{{ $client->id }}-title">Delete client?</h2>
                            </div>

                            <div class="modal-body">
                                <p>You are about to delete <strong>{{ $client->name }}</strong>. This cannot be undone.</p>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-primary"
                                    data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endsection
