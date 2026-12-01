<?php
/**
 * QUEUE  (Data structure 3) - FIFO: First In, First Out
 * A custom queue built on a PHP array. Items leave in the same order they entered.
 */
class Queue
{
    private array $items = [];

    public function enqueue($item): void { $this->items[] = $item; }           // add at back  O(1)

    public function dequeue()                                                  // remove front O(n) with array_shift
    {
        if ($this->isEmpty()) return null;
        return array_shift($this->items);
    }

    public function front() { return $this->isEmpty() ? null : $this->items[0]; }
    public function isEmpty(): bool { return count($this->items) === 0; }
    public function size(): int { return count($this->items); }
}

/**
 * Bill reminders are sorted by due date (Bubble Sort) and enqueued, so the bill that is
 * due FIRST is served FIRST (FIFO). The dashboard and reminders page dequeue them in order.
 */
class ReminderQueue
{
    private Queue $queue;

    public function __construct(array $pendingReminders)
    {
        $this->queue = new Queue();
        $sorted = BubbleSort::sort($pendingReminders, 'due_date', 'asc');
        foreach ($sorted as $r) {
            $this->queue->enqueue($r);
        }
    }

    public function next(): ?array { return $this->queue->front(); }

    /** Take up to $limit reminders from the front of the queue. */
    public function serve(int $limit = 5): array
    {
        $out = [];
        while (!$this->queue->isEmpty() && count($out) < $limit) {
            $out[] = $this->queue->dequeue();
        }
        return $out;
    }

    public function size(): int { return $this->queue->size(); }
}
