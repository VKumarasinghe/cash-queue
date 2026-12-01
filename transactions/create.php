<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
$errors = [];
$tx = ['type' => in_array($_GET['type'] ?? '', TX_TYPES, true) ? $_GET['type'] : 'Expense'];
$categories = load_categories($uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    [$tx, $errors] = validate_transaction($uid);
    [$receipt, $rerr] = handle_receipt();
    if ($rerr) $errors[] = $rerr;
    if (!$errors) {
        $st = db()->prepare('INSERT INTO transactions (user_id, type, title, amount, currency, category_id, transaction_date, payment_method, description, receipt_path)
            VALUES (?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$uid, $tx['type'], $tx['title'], $tx['amount'], $tx['currency'], $tx['category_id'], $tx['transaction_date'],
            $tx['payment_method'], $tx['description'] ?: null, $receipt]);
        flash('success', $tx['type'] . ' "' . $tx['title'] . '" added.');
        redirect('transactions/index.php');
    }
}
$pageTitle = 'Add Transaction'; $active = 'transactions'; $submitLabel = 'Save Transaction';
require __DIR__ . '/../includes/header.php';
?>
<div class="cq-card" style="max-width:820px"><?php require __DIR__ . '/_form.php'; ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
