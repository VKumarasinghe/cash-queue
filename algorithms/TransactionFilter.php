<?php
/**
 * FILTERING ALGORITHM  (Algorithm 6)
 * Walks through the list once and keeps only the transactions that satisfy ALL active criteria.
 * Time complexity: O(n * c) where c = number of criteria (constant, so effectively O(n)).
 * Used in: transactions list, CSV export.
 */
class TransactionFilter
{
    /**
     * @param array $criteria keys: type, category_id, date_from, date_to (empty values are ignored)
     */
    public static function apply(array $transactions, array $criteria): array
    {
        $result = [];
        $n = count($transactions);
        for ($i = 0; $i < $n; $i++) {
            $t = $transactions[$i];

            if (!empty($criteria['type']) && $t['type'] !== $criteria['type']) continue;
            if (!empty($criteria['category_id']) && (int)$t['category_id'] !== (int)$criteria['category_id']) continue;
            if (!empty($criteria['date_from']) && $t['transaction_date'] < $criteria['date_from']) continue;
            if (!empty($criteria['date_to']) && $t['transaction_date'] > $criteria['date_to']) continue;

            $result[] = $t;     // passed every check
        }
        return $result;
    }
}
