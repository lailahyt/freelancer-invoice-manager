<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * The numbers of the dashboard for one user.
 *
 * Every query goes through the user's own invoices() relation, so another user's data is
 * never counted. Amounts are added up by the database (SUM on the cents column), so no
 * invoice is loaded just to be added in PHP. "Today" and "this month" follow the app timezone.
 */
final class DashboardSummary
{
    /**
     * All amounts are integer cents.
     *
     * - unpaid: every unpaid invoice, including the overdue ones
     * - overdue: unpaid and the due date is before today (due today is not overdue yet)
     * - paid_this_month: paid invoices whose paid_at is in the current month
     *
     * @return array{unpaid: int, overdue: int, paid_this_month: int}
     */
    public function totals(User $user): array
    {
        // Half-open range: first moment of this month up to (not including) the first moment of the next one.
        $monthStart = now()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        return [
            'unpaid' => (int) $user->invoices()->unpaid()->sum('total'),
            'overdue' => (int) $user->invoices()->overdue()->sum('total'),
            'paid_this_month' => (int) $user->invoices()
                ->paid()
                ->where('paid_at', '>=', $monthStart)
                ->where('paid_at', '<', $nextMonthStart)
                ->sum('total'),
        ];
    }

    /**
     * The newest invoices, in the same order as the invoice list (issue date, then id).
     *
     * @return Collection<int, Invoice>
     */
    public function recentInvoices(User $user, int $limit = 5): Collection
    {
        return $user->invoices()
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
