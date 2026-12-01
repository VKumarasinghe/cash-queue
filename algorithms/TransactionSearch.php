<?php
/**
 * LINEAR SEARCH  (Algorithm 4)
 * Checks every element one by one from the start of the list until a match is found.
 * Time complexity: O(n) - in the worst case all n transactions are checked.
 * Space complexity: O(1) for byId, O(k) for byTitle (k matches).
 * Used in: transactions/index.php (search box)
 */
class TransactionSearch
{
    /** Return ALL transactions whose title contains $term (case-insensitive). */
    public static function byTitle(array $transactions, string $term): array
    {
        $term = strtolower(trim($term));
        if ($term === '') {
            return $transactions;
        }
        $results = [];
        $n = count($transactions);
        for ($i = 0; $i < $n; $i++) {                 // visit each element once
            if (self::contains(strtolower($transactions[$i]['title']), $term)) {
                $results[] = $transactions[$i];       // match found, keep it
            }
        }
        return $results;
    }

    /** Return the FIRST transaction with the given ID, or null (stops early when found). */
    public static function byId(array $transactions, int $id): ?array
    {
        $n = count($transactions);
        for ($i = 0; $i < $n; $i++) {
            if ((int)$transactions[$i]['id'] === $id) {
                return $transactions[$i];
            }
        }
        return null;
    }

    /** Manual substring check (no strpos/str_contains, so the logic is visible). */
    private static function contains(string $text, string $needle): bool
    {
        $tl = strlen($text);
        $nl = strlen($needle);
        if ($nl > $tl) return false;
        for ($i = 0; $i <= $tl - $nl; $i++) {
            $j = 0;
            while ($j < $nl && $text[$i + $j] === $needle[$j]) {
                $j++;
            }
            if ($j === $nl) return true;
        }
        return false;
    }
}
