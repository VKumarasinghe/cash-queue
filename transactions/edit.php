<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
$id = (int)($_GET['id'] ?? 0);

// Ownership check: the WHERE clause includes user_id
$st = db()->prepare('SELECT * FROM transactions WHERE id = ? AND user_id = ?');
$st->execute([$id, $uid]);
$tx = $st->fetch();
if (!$tx) { flash('danger', 'Transaction not found.'); redirect('transactions/index.php'); }

$errors = [];
$categories = load_categories($uid);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$new, $errors] = validate_transaction($uid);
    [$receipt, $rerr] = handle_receipt();
    if ($rerr) $errors[] = $rerr;
    if (!$errors) {
        $path = $receipt ?: $tx['receipt_path'];
        $up = db()->prepare('UPDATE transactions SET type=?, title=?, amount=?, currency=?, category_id=?, transaction_date=?, payment_method=?, description=?, receipt_path=?
            WHERE id = ? AND user_id = ?');
        $up->execute([$new['type'], $new['title'], $new['amount'], $new['currency'], $new['category_id'], $new['transaction_date'],
            $new['payment_method'], $new['description'] ?: null, $path, $id, $uid]);
        flash('success', 'Transaction updated.');
        redirect('transactions/index.php');
    }
    $tx = array_merge($tx, $new);
}
$pageTitle = 'Edit Transaction'; $active = 'transactions'; $submitLabel = 'Update Transaction';
require __DIR__ . '/../includes/header.php';
?>
<div class="cq-card" style="max-width:820px"><?php require __DIR__ . '/_form.php'; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
