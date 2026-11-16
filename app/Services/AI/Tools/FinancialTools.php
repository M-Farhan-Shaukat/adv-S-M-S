<?php

namespace App\Services\AI\Tools;

use App\Exceptions\AIAuthorizationException;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\School;
use App\Models\User;

class FinancialTools
{
    public function getIncomeExpenseReport(array $args, User $user, School $school): array
    {
        if (!$user->can('view report')) {
            throw new AIAuthorizationException();
        }

        $dateFrom = $args['date_from'] ?? null;
        $dateTo   = $args['date_to']   ?? null;

        if (!$dateFrom || !$dateTo) {
            throw new \InvalidArgumentException('date_from and date_to are required.');
        }

        // Income from payments
        $income = Payment::where('school_id', $school->id)
            ->whereBetween('paid_at', [$dateFrom . ' 00:00:00', $dateTo . ' 23:59:59'])
            ->sum('amount');

        // Expenses
        $expenses = Expense::where('school_id', $school->id)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->sum('amount');

        $expenseByCategory = Expense::where('school_id', $school->id)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->with('category')
            ->get()
            ->groupBy(fn($e) => $e->category?->name ?? 'Uncategorized')
            ->map(fn($g) => $g->sum('amount'))
            ->toArray();

        return [
            'period'                => ['from' => $dateFrom, 'to' => $dateTo],
            'total_income'          => $income,
            'total_expenses'        => $expenses,
            'net'                   => $income - $expenses,
            'expenses_by_category'  => $expenseByCategory,
            'generated_at'          => now()->toDateTimeString(),
            'note'                  => 'Income is from fee payments. Expense management UI is not yet available; expense records may be incomplete.',
        ];
    }
}
