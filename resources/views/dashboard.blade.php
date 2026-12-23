@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Welcome back, ' . $user->name)

@section('content')
    @use('App\Support\Money')

    {{--
        Entrance animation (dashboard-cards-enter and stat-count-up): only the first time the dashboard is opened
        in this browser session. This small script runs before the cards are drawn, so they never flash.
        It sets the class "dashboard-first" and remembers the visit in sessionStorage. If storage is blocked,
        nothing animates. The amounts in the page are always the final values.
    --}}
    <script>
        try {
            if (!sessionStorage.getItem('dashboard-seen')) {
                sessionStorage.setItem('dashboard-seen', '1');
                document.documentElement.classList.add('dashboard-first');
            }
        } catch (error) {
            // Storage is not available: show the dashboard without the entrance animation.
        }
    </script>

    {{-- The amounts come from the server in cents. data-value holds the final value for the count-up. --}}
    @if ($recentInvoices->isNotEmpty())
        <div class="page-actions">
            <a href="{{ route('invoices.create') }}" class="btn btn-primary">New invoice</a>
        </div>
    @endif

    <div class="dashboard-stats">
        <x-stat-card label="Total Unpaid" icon="clock" :cents="$totals['unpaid']" :value="Money::format($totals['unpaid'])" />
        <x-stat-card label="Overdue" icon="alert" :cents="$totals['overdue']" :value="Money::format($totals['overdue'])" />
        <x-stat-card label="Paid This Month" icon="check-circle" :cents="$totals['paid_this_month']"
            :value="Money::format($totals['paid_this_month'])" />
    </div>

    <x-card class="card-flush dashboard-table-card">
        <h2 class="table-card-heading h3">Recent Invoices</h2>

        @if ($recentInvoices->isEmpty())
            <x-empty-state title="No invoices yet" message="Invoices you create will appear here."
                action-label="Create invoice" :action-url="route('invoices.create')" />
        @else
            <div class="table-responsive">
                <table class="table table-hover data-table">
                    <thead>
                        <tr>
                            <th scope="col">Number</th>
                            <th scope="col">Client</th>
                            <th scope="col" class="d-none d-lg-table-cell">Due date</th>
                            <th scope="col" class="num">Total</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentInvoices as $invoice)
                            <tr>
                                <td><a href="{{ route('invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                <td>{{ $invoice->bill_to_name }}</td>
                                <td class="d-none d-lg-table-cell">{{ $invoice->due_date->format('M j, Y') }}</td>
                                <td class="num">{{ Money::format($invoice->total) }}</td>
                                <td><x-status-badge :status="$invoice->display_status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection