<?php
/**
 * NEW FEATURE 1 - INTELLIGENT BUDGET MONITORING SYSTEM
 * BUDGET COMPARISON ALGORITHM (Algorithm 8) + Summation + Utilization calculation
 *
 * Steps:
 *   1. Retrieve this month's expenses (done by the caller from the database)
 *   2. SUM the expenses (ExpenseCalculator)
 *   3. COMPARE spent with the budget limit
 *   4. utilization % = spent / budget * 100
 *   5. remaining = budget - spent
 *   6. status: >=100 Exceeded, >=80 Warning, else OK
 * Example: budget 50,000, spent 43,000 => 86% used, 7,000 remaining, status "warning".
 * Time complexity: O(n + b) - n transactions summed, b budgets compared.
 */
class BudgetMonitor
{
    public const WARNING_AT = 80.0;
    public const EXCEEDED_AT = 100.0;

    /** Compare one spent amount against one budget limit. */
    public static function compare(float $spent, float $limit): array
    {
        $utilization = $limit > 0 ? ($spent / $limit) * 100 : 0.0;
        if ($limit > 0 && $utilization >= self::EXCEEDED_AT) {
            $status = 'exceeded';
            $message = 'Budget exceeded!';
        } elseif ($limit > 0 && $utilization >= self::WARNING_AT) {
            $status = 'warning';
            $message = 'Warning: ' . round($utilization) . '% of budget used.';
        } else {
            $status = 'ok';
            $message = 'On track.';
        }
        return [
            'limit' => $limit,
            'spent' => $spent,
            'remaining' => $limit - $spent,       // negative means overspent
            'utilization' => round($utilization, 1),
            'status' => $status,
            'message' => $message,
        ];
    }

    /**
     * Analyse the overall monthly budget and every category budget.
     * @param array $budgets rows from the budgets table (category_id NULL = overall)
     */
    public static function analyze(array $transactions, array $budgets, string $month, string $currency = 'LKR'): array
    {
        $spentTotal = ExpenseCalculator::monthlyExpenses($transactions, $month, $currency);
        $spentByCat = ExpenseCalculator::categorySpendingById($transactions, $month, $currency);

        $overall = null;
        $categories = [];
        foreach ($budgets as $b) {
            if ($b['category_id'] === null) {
                $overall = self::compare($spentTotal, (float)$b['amount']);
            } else {
                $row = self::compare($spentByCat[(int)$b['category_id']] ?? 0.0, (float)$b['amount']);
                $row['category_id'] = (int)$b['category_id'];
                $row['category_name'] = $b['category_name'];
                $categories[] = $row;
            }
        }
        // categories that are over their limit (used for alerts)
        $exceeding = [];
        foreach ($categories as $c) {
            if ($c['status'] === 'exceeded') $exceeding[] = $c['category_name'];
        }
        return ['overall' => $overall, 'categories' => $categories, 'exceeding' => $exceeding, 'spent_total' => $spentTotal];
    }
}
