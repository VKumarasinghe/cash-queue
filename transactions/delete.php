<?php
// Delete a transaction (PUSH on the recovery stack) or Undo (POP from the stack).
require_once __DIR__ . '/../includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('transactions/index.php');
csrf_verify();

$stack = new TransactionStack(db(), user_id());
$action = clean('action') ?: 'delete';

if ($action === 'undo') {
    $title = $stack->popAndRestore();                    // POP + restore
    $title !== null ? flash('success', 'Restored "' . $title . '" from the recovery stack.')
                    : flash('warning', 'Nothing to restore.');
} else {
    $id = (int)($_POST['id'] ?? 0);
    $stack->deleteAndPush($id)                           // PUSH
        ? flash('warning', 'Transaction deleted. You can undo this from the Recovery Stack panel.')
        : flash('danger', 'Transaction not found.');
}
redirect('transactions/index.php');
