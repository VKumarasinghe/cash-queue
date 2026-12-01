<?php
/**
 * BUBBLE SORT  (Algorithm 5) - optimized version
 * Repeatedly compares neighbouring elements and swaps them if they are in the wrong order.
 * After each pass the largest (or smallest) remaining value "bubbles" to its final position.
 * Time complexity:
 *   Best case    O(n)   - list already sorted; the "swapped" flag stops after one pass
 *   Average case O(n^2)
 *   Worst case   O(n^2) - list in reverse order
 * Space complexity: O(1) - sorts in place (on a copy of the array).
 * Used in: transactions list (sort by amount/date), ReminderQueue (sort by due date).
 */
class BubbleSort
{
    /**
     * @param array  $items     list of associative arrays
     * @param string $key       field to sort by (e.g. 'amount', 'transaction_date')
     * @param string $direction 'asc' or 'desc'
     */
    public static function sort(array $items, string $key, string $direction = 'asc'): array
    {
        $n = count($items);
        for ($pass = 0; $pass < $n - 1; $pass++) {
            $swapped = false;                                   // optimization flag
            for ($i = 0; $i < $n - $pass - 1; $i++) {
                $a = self::value($items[$i][$key]);
                $b = self::value($items[$i + 1][$key]);
                $outOfOrder = ($direction === 'asc') ? ($a > $b) : ($a < $b);
                if ($outOfOrder) {                              // swap neighbours
                    $tmp = $items[$i];
                    $items[$i] = $items[$i + 1];
                    $items[$i + 1] = $tmp;
                    $swapped = true;
                }
            }
            if (!$swapped) {                                    // no swaps => already sorted
                break;
            }
        }
        return $items;
    }

    private static function value($v)
    {
        return is_numeric($v) ? (float)$v : strtolower((string)$v);  // numbers and ISO dates compare correctly
    }
}
