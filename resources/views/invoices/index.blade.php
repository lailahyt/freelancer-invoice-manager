@extends('layouts.app')

@section('title', 'Invoices')

@section('content')
    @use('App\Support\Money')

    @php
        $tabs = [
            'all' => 'All',
            'unpaid' => 'Unpaid',
            'overdue' => 'Overdue',
            'paid' => 'Paid',
        ];

        // Each tab has its own text for the case that it has no invoices.
        $emptyTexts = [
            'unpaid' => ['No unpaid invoices', 'Invoices that are not paid yet will appear here.'],
            'overdue' => ['No overdue invoices', 'Unpaid invoices that are past their due date will appear here.'],
            'paid' => ['No paid invoices', 'Invoices you mark as paid will appear here.'],
        ];
    @endphp

    @if ($status === 'all' && $invoices->total() === 0)
        <x-card>
            <x-empty-state title="No invoices yet" message="Invoices you create will appear here."
                action-label="Create invoice" :action-url="route('invoices.create')" />
        </x-card>
    @else
        <div class="page-actions">
            <a href="{{ route('invoices.create') }}" class="btn btn-primary">New invoice</a>
        </div>

        {{-- The active tab follows ?status=. aria-current="true" marks it (not "page", which is for the menu). --}}
        <nav aria-label="Filter invoices">
            <ul class="tabs">
                @foreach ($tabs as $key => $label)
                    <li>
                        <a href="{{ $key === 'all' ? route('invoices.index') : route('invoices.index', ['status' => $key]) }}"
                            @class(['tab', 'tab-active' => $status === $key])
                            @if ($status === $key) aria-current="true" @endif>{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($invoices->total() === 0)
            <x-card>
                <x-empty-state :title="$emptyTexts[$status][0]" :message="$emptyTexts[$status][1]" />
            </x-card>
        @else
            <x-card class="card-flush">
                <div class="table-responsive">
                    <table class="table table-hover data-table">
                        <thead>
                            <tr>
                                <th scope="col">Number</th>
                                <th scope="col">Client</th>
                                <th scope="col" class="d-none d-lg-table-cell">Issue date</th>
                                <th scope="col">Due date</th>
                                <th scope="col" class="num">Total</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                    <td>{{ $invoice->bill_to_name }}</td>
                                    <td class="d-none d-lg-table-cell">{{ $invoice->issue_date->format('M j, Y') }}</td>
                                    <td>{{ $invoice->due_date->format('M j, Y') }}</td>
                                    <td class="num">{{ Money::format($invoice->total) }}</td>
                                    <td><x-status-badge :status="$invoice->display_status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            {{ $invoices->links() }}
        @endif
    @endif
@endsection
