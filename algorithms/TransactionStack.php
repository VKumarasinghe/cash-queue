<?php
/**
 * STACK  (Data structure 2) - LIFO: Last In, First Out
 * A custom stack built on a PHP array. Only the TOP element can be accessed.
 */
class Stack
{
    private array $items = [];

    public function push($item): void { $this->items[] = $item; }               // add on top   O(1)

    public function pop()                                                       // remove top   O(1)
    {
        if ($this->isEmpty()) return null;
        return array_pop($this->items);
    }

    public function peek()                                                      // look at top  O(1)
    {
        return $this->isEmpty() ? null : $this->items[count($this->items) - 1];
    }

    public function isEmpty(): bool { return count($this->items) === 0; }
    public function size(): int { return count($this->items); }
    public function toArray(): array { return array_reverse($this->items); }    // top first (for display)
}

/**
 * NEW FEATURE 2 - TRANSACTION RECOVERY SYSTEM USING STACK
 * Deleting a transaction copies it to the deleted_transactions table (persistent) and the
 * row ID is PUSHED on the stack. Undo POPS the most recently deleted one and restores it.
 * The stack is rebuilt from the database (oldest first) on each request, so it survives logout.
 * Every query includes user_id, so a user can only restore their own transactions.
 */
class TransactionStack
{
    private Stack $stack;
    private PDO $pdo;
    private int $userId;

    public function __construct(PDO $pdo, int $userId)
    {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->stack = new Stack();
        $st = $pdo->prepare('SELECT id FROM deleted_transactions WHERE user_id = ? ORDER BY id ASC');
        $st->execute([$userId]);
        foreach ($st->fetchAll() as $row) {
            $this->stack->push((int)$row['id']);       // oldest pushed first => newest on top
        }
    }

    /** Delete: move the transaction into the recovery table and push it on the stack. */
    public function deleteAndPush(int $txId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('SELECT * FROM transactions WHERE id = ? AND user_id = ?');
            $st->execute([$txId, $this->userId]);
            $t = $st->fetch();
            if (!$t) { $this->pdo->rollBack(); return false; }

            $ins = $this->pdo->prepare('INSERT INTO deleted_transactions
                (user_id, original_id, type, title, amount, currency, category_id, transaction_date, payment_method, description, receipt_path)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $ins->execute([$this->userId, $t['id'], $t['type'], $t['title'], $t['amount'], $t['currency'],
                $t['category_id'], $t['transaction_date'], $t['payment_method'], $t['description'], $t['receipt_path']]);
            $this->stack->push((int)$this->pdo->lastInsertId());

            $del = $this->pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?');
            $del->execute([$txId, $this->userId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    /** Undo: pop the latest deleted transaction and put it back. Returns its title or null. */
    public function popAndRestore(): ?string
    {
        if ($this->stack->isEmpty()) return null;
        $deletedId = $this->stack->peek();

        $this->pdo->beginTransaction();
        try {
            // Ownership check: user_id must match the logged-in user
            $st = $this->pdo->prepare('SELECT * FROM deleted_transactions WHERE id = ? AND user_id = ?');
            $st->execute([$deletedId, $this->userId]);
            $t = $st->fetch();
            if (!$t) { $this->pdo->rollBack(); return null; }

            // category may have been deleted meanwhile
            $catId = $t['category_id'];
            if ($catId !== null) {
                $c = $this->pdo->prepare('SELECT id FROM categories WHERE id = ?');
                $c->execute([$catId]);
                if (!$c->fetch()) $catId = null;
            }
            $ins = $this->pdo->prepare('INSERT INTO transactions
                (user_id, type, title, amount, currency, category_id, transaction_date, payment_method, description, receipt_path)
                VALUES (?,?,?,?,?,?,?,?,?,?)');
            $ins->execute([$this->userId, $t['type'], $t['title'], $t['amount'], $t['currency'], $catId,
                $t['transaction_date'], $t['payment_method'], $t['description'], $t['receipt_path']]);

            $rm = $this->pdo->prepare('DELETE FROM deleted_transactions WHERE id = ? AND user_id = ?');
            $rm->execute([$deletedId, $this->userId]);
            $this->pdo->commit();
            $this->stack->pop();                      // only pop after the database work succeeded
            return $t['title'];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return null;
        }
    }

    /** Details of the top item (for the "Undo: <title>" button). */
    public function peekDetails(): ?array
    {
        $id = $this->stack->peek();
        if ($id === null) return null;
        $st = $this->pdo->prepare('SELECT * FROM deleted_transactions WHERE id = ? AND user_id = ?');
        $st->execute([$id, $this->userId]);
        return $st->fetch() ?: null;
    }

    public function isEmpty(): bool { return $this->stack->isEmpty(); }
    public function size(): int { return $this->stack->size(); }

    /** Recently deleted list, newest (top of stack) first. */
    public function listDetails(int $limit = 5): array
    {
        $out = [];
        foreach (array_slice($this->stack->toArray(), 0, $limit) as $id) {
            $st = $this->pdo->prepare('SELECT * FROM deleted_transactions WHERE id = ? AND user_id = ?');
            $st->execute([$id, $this->userId]);
            if ($r = $st->fetch()) $out[] = $r;
        }
        return $out;
    }
}
