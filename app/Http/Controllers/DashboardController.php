<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\DashboardSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Totals and the 5 newest invoices of the logged-in user only.
     */
    public function __invoke(Request $request, DashboardSummary $summary): View
    {
        Gate::authorize('viewAny', Invoice::class);

        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'totals' => $summary->totals($user),
            'recentInvoices' => $summary->recentInvoices($user),
        ]);
    }
}
