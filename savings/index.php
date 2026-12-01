<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $a = clean('action');
    if ($a === 'create') {
        $name = clean('name'); $target = clean('target_amount'); $date = clean('target_date');
        if ($name === '' || mb_strlen($name) > 100 || !valid_amount($target) || !valid_date($date)) flash('danger', 'Enter a name, a positive target amount and a valid target date.');
        else { db()->prepare('INSERT INTO savings_goals (user_id, name, target_amount, target_date) VALUES (?,?,?,?)')->execute([$uid, $name, $target, $date]); flash('success', 'Savings goal created.'); }
    } elseif ($a === 'contribute') {
        $gid = (int)($_POST['goal_id'] ?? 0); $amt = clean('amount'); $date = clean('contribution_date') ?: date('Y-m-d');
        $own = db()->prepare('SELECT id FROM savings_goals WHERE id = ? AND user_id = ?'); $own->execute([$gid, $uid]);
        if (!$own->fetch()) flash('danger', 'Goal not found.');
        elseif (!valid_amount($amt) || !valid_date($date)) flash('danger', 'Enter a valid amount and date.');
        else { db()->prepare('INSERT INTO savings_contributions (goal_id, user_id, amount, contribution_date) VALUES (?,?,?,?)')->execute([$gid, $uid, $amt, $date]); flash('success', 'Contribution recorded.'); }
    } elseif ($a === 'delete') {
        db()->prepare('DELETE FROM savings_goals WHERE id = ? AND user_id = ?')->execute([(int)($_POST['goal_id'] ?? 0), $uid]);
        flash('success', 'Goal deleted.');
    }
    redirect('savings/index.php');
}
$st = db()->prepare('SELECT g.*, COALESCE((SELECT SUM(amount) FROM savings_contributions WHERE goal_id = g.id AND user_id = g.user_id),0) AS saved
    FROM savings_goals g WHERE g.user_id = ? ORDER BY g.target_date');
$st->execute([$uid]);
$goals = $st->fetchAll();
$pageTitle = 'Savings Goals'; $active = 'savings';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
<div class="col-lg-4"><div class="cq-card"><h5 class="mb-3"><i class="bi bi-bullseye me-2"></i>New goal (LKR)</h5>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="mb-3"><label class="form-label">Goal name</label><input name="name" class="form-control" maxlength="100" required placeholder="e.g. New laptop"></div>
    <div class="mb-3"><label class="form-label">Target amount</label><input type="number" step="0.01" min="0.01" name="target_amount" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Target date</label><input type="date" name="target_date" class="form-control" required></div>
    <button class="btn btn-primary w-100">Create goal</button></form></div></div>
<div class="col-lg-8">
  <?php foreach ($goals as $g):
    $pct = $g['target_amount'] > 0 ? min(100, round($g['saved'] / $g['target_amount'] * 100, 1)) : 0;
    $remaining = max(0, $g['target_amount'] - $g['saved']);
    $daysLeft = (int)floor((strtotime($g['target_date']) - strtotime(date('Y-m-d'))) / 86400); ?>
    <div class="cq-card mb-3">
      <div class="d-flex justify-content-between align-items-start">
        <div><h5 class="mb-0"><?= e($g['name']) ?></h5>
          <small class="text-muted">Target <?= e(date('d M Y', strtotime($g['target_date']))) ?> · <?= $daysLeft >= 0 ? $daysLeft . ' days left' : 'date passed' ?></small></div>
        <?php if ($pct >= 100): ?><span class="badge bg-success">Goal reached!</span><?php endif; ?>
      </div>
      <div class="progress my-3"><div class="progress-bar ok" style="width:<?= $pct ?>%"></div></div>
      <div class="row text-center g-2 mb-3">
        <div class="col-4"><div class="stat-label">Saved</div><strong><?= e(money($g['saved'])) ?></strong></div>
        <div class="col-4"><div class="stat-label">Target</div><strong><?= e(money($g['target_amount'])) ?></strong></div>
        <div class="col-4"><div class="stat-label">Remaining (<?= $pct ?>%)</div><strong><?= e(money($remaining)) ?></strong></div>
      </div>
      <form method="post" class="row g-2"><?= csrf_field() ?><input type="hidden" name="action" value="contribute"><input type="hidden" name="goal_id" value="<?= (int)$g['id'] ?>">
        <div class="col-sm-4"><input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="Amount" required></div>
        <div class="col-sm-4"><input type="date" name="contribution_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-sm-4 d-flex gap-2"><button class="btn btn-emerald flex-fill">Contribute</button></div></form>
      <form method="post" class="text-end mt-2" data-confirm="Delete this goal and its contributions?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="goal_id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-link text-danger">Delete goal</button></form>
    </div>
  <?php endforeach; ?>
  <?php if (!$goals): ?><div class="cq-card empty-state"><i class="bi bi-piggy-bank"></i>No savings goals yet. Create your first goal!</div><?php endif; ?>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
