<?php
/**
 * SUMMATION ALGORITHM  (Algorithm 7)
 * Loops through the transaction list and accumulates running totals.
 * Time complexity: O(n) - one pass. Space: O(k) for grouped results.
 * Rules: Transfers are NEVER counted as income or expense.
 *        Currencies are never mixed: every function takes a $currency argument (default LKR).
 */
class ExpenseCalculator
{
    public static function totalIncome(array $tx, string $currency = 'LKR'): float
    {
        return self::sumType($tx, 'Income', $currency);
    }

    public static function totalExpenses(array $tx, string $currency = 'LKR'): float
    {
        return self::sumType($tx, 'Expense', $currency);
    }

    public static function balance(array $tx, string $currency = 'LKR'): float
    {
        return self::totalIncome($tx, $currency) - self::totalExpenses($tx, $currency);
    }

    /** Total expenses in a given month ($month = 'YYYY-MM'). */
    public static function monthlyExpenses(array $tx, string $month, string $currency = 'LKR'): float
    {
        $sum = 0.0;
        foreach ($tx as $t) {
            if ($t['type'] === 'Expense' && $t['currency'] === $currency && substr($t['transaction_date'], 0, 7) === $month) {
                $sum += (float)$t['amount'];
            }
        }
        return $sum;
    }

    public static function monthlyIncome(array $tx, string $month, string $currency = 'LKR'): float
    {
        $sum = 0.0;
        foreach ($tx as $t) {
            if ($t['type'] === 'Income' && $t['currency'] === $currency && substr($t['transaction_date'], 0, 7) === $month) {
                $sum += (float)$t['amount'];
            }
        }
        return $sum;
    }

    /** Expense totals grouped by category name (optionally limited to one month). */
    public static function categorySpending(array $tx, ?string $month = null, string $currency = 'LKR'): array
    {
        $totals = [];
        foreach ($tx as $t) {
            if ($t['type'] !== 'Expense' || $t['currency'] !== $currency) continue;
            if ($month !== null && substr($t['transaction_date'], 0, 7) !== $month) continue;
            $name = $t['category_name'] ?? 'Uncategorized';
            $totals[$name] = ($totals[$name] ?? 0.0) + (float)$t['amount'];
        }
        return $totals;
    }

    /** Expense totals per category ID (used by the budget monitor). */
    public static function categorySpendingById(array $tx, string $month, string $currency = 'LKR'): array
    {
        $totals = [];
        foreach ($tx as $t) {
            if ($t['type'] !== 'Expense' || $t['currency'] !== $currency) continue;
            if (substr($t['transaction_date'], 0, 7) !== $month) continue;
            $id = (int)$t['category_id'];
            $totals[$id] = ($totals[$id] ?? 0.0) + (float)$t['amount'];
        }
        return $totals;
    }

    /** Daily totals for one month: [ '2026-12-01' => ['income'=>x,'expense'=>y], ... ] */
    public static function dailySummary(array $tx, string $month, string $currency = 'LKR'): array
    {
        $days = [];
        foreach ($tx as $t) {
            if ($t['currency'] !== $currency || substr($t['transaction_date'], 0, 7) !== $month) continue;
            if ($t['type'] === 'Transfer') continue;
            $d = $t['transaction_date'];
            if (!isset($days[$d])) $days[$d] = ['income' => 0.0, 'expense' => 0.0];
            $days[$d][$t['type'] === 'Income' ? 'income' : 'expense'] += (float)$t['amount'];
        }
        ksort($days);
        return $days;
    }

    /** Monthly totals for one year: month number (1-12) => ['income','expense'] */
    public static function yearlySummary(array $tx, int $year, string $currency = 'LKR'): array
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) $months[$m] = ['income' => 0.0, 'expense' => 0.0];
        foreach ($tx as $t) {
            if ($t['currency'] !== $currency || $t['type'] === 'Transfer') continue;
            if ((int)substr($t['transaction_date'], 0, 4) !== $year) continue;
            $m = (int)substr($t['transaction_date'], 5, 2);
            $months[$m][$t['type'] === 'Income' ? 'income' : 'expense'] += (float)$t['amount'];
        }
        return $months;
    }

    /** Totals for every currency present: ['LKR'=>['income','expense','balance'], 'USD'=>...] */
    public static function totalsByCurrency(array $tx): array
    {
        $out = [];
        foreach ($tx as $t) {
            if ($t['type'] === 'Transfer') continue;
            $c = $t['currency'];
            if (!isset($out[$c])) $out[$c] = ['income' => 0.0, 'expense' => 0.0, 'balance' => 0.0];
            $key = $t['type'] === 'Income' ? 'income' : 'expense';
            $out[$c][$key] += (float)$t['amount'];
        }
        foreach ($out as $c => $v) $out[$c]['balance'] = $v['income'] - $v['expense'];
        return $out;
    }

    private static function sumType(array $tx, string $type, string $currency): float
    {
        $sum = 0.0;
        foreach ($tx as $t) {
            if ($t['type'] === $type && $t['currency'] === $currency) {
                $sum += (float)$t['amount'];
            }
        }
        return $sum;
    }
}
