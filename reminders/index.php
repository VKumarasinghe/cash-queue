<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $a = clean('action'); $id = (int)($_POST['id'] ?? 0);
    if ($a === 'add') {
        $title = clean('title'); $date = clean('due_date'); $amt = clean('amount');
        if ($title === '' || mb_strlen($title) > 120 || !valid_date($date) || ($amt !== '' && !valid_amount($amt))) flash('danger', 'Enter a title, a valid due date and (optionally) a positive amount.');
        else { db()->prepare('INSERT INTO reminders (user_id, title, amount, due_date) VALUES (?,?,?,?)')->execute([$uid, $title, $amt === '' ? null : $amt, $date]); flash('success', 'Reminder added.'); }
    } elseif ($a === 'complete') {
        db()->prepare('UPDATE reminders SET is_completed = 1 WHERE id = ? AND user_id = ?')->execute([$id, $uid]); flash('success', 'Marked as paid/completed.');
    } elseif ($a === 'delete') {
        db()->prepare('DELETE FROM reminders WHERE id = ? AND user_id = ?')->execute([$id, $uid]); flash('success', 'Reminder deleted.');
    }
    redirect('reminders/index.php');
}
$st = db()->prepare('SELECT * FROM reminders WHERE user_id = ? AND is_completed = 0'); $st->execute([$uid]);
$queue = new ReminderQueue($st->fetchAll());      // QUEUE (FIFO): earliest due date is served first
$next = $queue->next();
$pending = $queue->serve(100);
$done = db()->prepare('SELECT * FROM reminders WHERE user_id = ? AND is_completed = 1 ORDER BY due_date DESC LIMIT 10'); $done->execute([$uid]); $done = $done->fetchAll();
$today = date('Y-m-d');
$pageTitle = 'Bill Reminders'; $active = 'reminders';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
<div class="col-lg-4"><div class="cq-card"><h5 class="mb-3"><i class="bi bi-bell me-2"></i>Add reminder</h5>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <div class="mb-3"><label class="form-label">Bill / title</label><input name="title" class="form-control" maxlength="120" required placeholder="e.g. Electricity bill"></div>
    <div class="mb-3"><label class="form-label">Amount (optional)</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control"></div>
    <div class="mb-3"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control" required></div>
    <button class="btn btn-primary w-100">Add reminder</button></form></div></div>
<div class="col-lg-8">
  <div class="cq-card mb-4">
    <div class="d-flex justify-content-between"><h5>Upcoming bills <span class="algo-badge">Queue · FIFO</span></h5><span class="text-muted small"><?= count($pending) ?> pending</span></div>
    <?php if ($next): ?><div class="alert alert-info cq-alert py-2"><i class="bi bi-arrow-right-circle me-1"></i>Front of queue: <strong><?= e($next['title']) ?></strong> due <?= e(date('d M Y', strtotime($next['due_date']))) ?></div><?php endif; ?>
    <?php foreach ($pending as $i => $r): $overdue = $r['due_date'] < $today; $days = (int)floor((strtotime($r['due_date']) - strtotime($today)) / 86400); ?>
      <div class="d-flex align-items-center justify-content-between py-3 border-bottom flex-wrap gap-2">
        <div><span class="badge bg-dark me-2">#<?= $i + 1 ?></span><strong><?= e($r['title']) ?></strong>
          <?= $r['amount'] !== null ? '<span class="text-muted"> · ' . e(money($r['amount'])) . '</span>' : '' ?><br>
          <small class="<?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>"><?= e(date('D, d M Y', strtotime($r['due_date']))) ?> — <?= $overdue ? 'OVERDUE by ' . abs($days) . ' day(s)' : ($days === 0 ? 'due today' : "in $days day(s)") ?></small></div>
        <div class="d-flex gap-1">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-emerald"><i class="bi bi-check2"></i> Done</button></form>
          <form method="post" data-confirm="Delete this reminder?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
        </div></div>
    <?php endforeach; ?>
    <?php if (!$pending): ?><div class="empty-state"><i class="bi bi-bell-slash"></i>No upcoming bills.</div><?php endif; ?>
  </div>
  <?php if ($done): ?><div class="cq-card"><h5>Completed</h5>
    <?php foreach ($done as $r): ?><div class="py-2 border-bottom text-muted"><i class="bi bi-check-circle-fill text-success me-2"></i><?= e($r['title']) ?> · <?= e(date('d M Y', strtotime($r['due_date']))) ?></div><?php endforeach; ?></div><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
