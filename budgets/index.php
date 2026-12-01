<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
$month = clean('month', 'GET');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $month = clean('month');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
    $action = clean('action');
    if ($action === 'set') {
        $amount = clean('amount'); $cat = clean('category_id');
        if (!valid_amount($amount)) { flash('danger', 'Budget amount must be a positive number.'); redirect("budgets/index.php?month=$month"); }
        if ($cat !== '' && (!ctype_digit($cat) || !category_allowed($uid, (int)$cat, 'Expense'))) { flash('danger', 'Invalid category.'); redirect("budgets/index.php?month=$month"); }
        $catId = $cat === '' ? null : (int)$cat;
        // Upsert: update if a budget for this month+category exists, otherwise insert
        $find = db()->prepare('SELECT id FROM budgets WHERE user_id = ? AND budget_month = ? AND category_id <=> ?');
        $find->execute([$uid, $month, $catId]);
        if ($row = $find->fetch()) db()->prepare('UPDATE budgets SET amount = ? WHERE id = ? AND user_id = ?')->execute([$amount, $row['id'], $uid]);
        else db()->prepare('INSERT INTO budgets (user_id, category_id, budget_month, amount) VALUES (?,?,?,?)')->execute([$uid, $catId, $month, $amount]);
        flash('success', 'Budget saved.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM budgets WHERE id = ? AND user_id = ?')->execute([(int)($_POST['id'] ?? 0), $uid]);
        flash('success', 'Budget removed.');
    }
    redirect("budgets/index.php?month=$month");
}

$st = db()->prepare('SELECT b.*, c.name AS category_name FROM budgets b LEFT JOIN categories c ON c.id = b.category_id WHERE b.user_id = ? AND b.budget_month = ?');
$st->execute([$uid, $month]);
$budgets = $st->fetchAll();
$analysis = BudgetMonitor::analyze(load_transactions($uid), $budgets, $month);   // NEW FEATURE 1
$bid = [];  foreach ($budgets as $b) $bid[$b['category_id'] === null ? 0 : (int)$b['category_id']] = (int)$b['id'];
$expCats = load_categories($uid, 'Expense');
$ov = $analysis['overall'];

function budget_bar(array $r): string {
    $w = min(100, $r['utilization']);
    return '<div class="progress"><div class="progress-bar ' . $r['status'] . '" style="width:' . $w . '%"></div></div>';
}
function budget_badge(array $r): string {
    $c = ['ok' => 'success', 'warning' => 'warning text-dark', 'exceeded' => 'danger'][$r['status']];
    return '<span class="badge bg-' . $c . '">' . e($r['message']) . '</span>';
}
$pageTitle = 'Budget Management'; $active = 'budgets';
require __DIR__ . '/../includes/header.php';
?>
<form method="get" class="d-flex align-items-center gap-2 mb-4"><label class="fw-semibold">Month</label>
  <input type="month" name="month" value="<?= e($month) ?>" class="form-control" style="max-width:190px" onchange="this.form.submit()"></form>

<div class="row g-4">
<div class="col-lg-8">
  <div class="cq-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">Overall monthly budget <span class="algo-badge">Budget Monitor</span></h5><?= $ov ? budget_badge($ov) : '' ?></div>
    <?php if ($ov): ?>
      <?= budget_bar($ov) ?>
      <div class="row text-center mt-3 g-2">
        <div class="col-3"><div class="stat-label">Budget</div><strong><?= e(money($ov['limit'])) ?></strong></div>
        <div class="col-3"><div class="stat-label">Spent</div><strong><?= e(money($ov['spent'])) ?></strong></div>
        <div class="col-3"><div class="stat-label">Used</div><strong><?= $ov['utilization'] ?>%</strong></div>
        <div class="col-3"><div class="stat-label">Remaining</div><strong class="<?= $ov['remaining'] < 0 ? 'text-danger' : '' ?>"><?= e(money($ov['remaining'])) ?></strong></div>
      </div>
      <form method="post" class="mt-3 text-end" data-confirm="Remove this budget?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="month" value="<?= e($month) ?>"><input type="hidden" name="id" value="<?= $bid[0] ?? 0 ?>"><button class="btn btn-sm btn-light text-danger">Remove</button></form>
    <?php else: ?><div class="empty-state py-3"><i class="bi bi-pie-chart"></i>No overall budget set for this month. Spent so far: <strong><?= e(money($analysis['spent_total'])) ?></strong></div><?php endif; ?>
  </div>

  <?php if ($analysis['exceeding']): ?><div class="alert alert-danger cq-alert"><i class="bi bi-exclamation-octagon-fill me-2"></i>Categories over budget: <strong><?= e(implode(', ', $analysis['exceeding'])) ?></strong></div><?php endif; ?>

  <div class="cq-card"><h5 class="mb-3">Category budgets</h5>
    <?php foreach ($analysis['categories'] as $c): ?>
      <div class="mb-4">
        <div class="d-flex justify-content-between mb-1"><strong><?= e($c['category_name']) ?></strong>
          <span><?= budget_badge($c) ?>
          <form method="post" class="d-inline" data-confirm="Remove this budget?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="month" value="<?= e($month) ?>"><input type="hidden" name="id" value="<?= $bid[$c['category_id']] ?? 0 ?>"><button class="btn btn-sm btn-link text-danger p-0 ms-2"><i class="bi bi-x-lg"></i></button></form></span></div>
        <?= budget_bar($c) ?>
        <div class="small text-muted mt-1"><?= e(money($c['spent'])) ?> of <?= e(money($c['limit'])) ?> (<?= $c['utilization'] ?>%) · Remaining <?= e(money($c['remaining'])) ?></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$analysis['categories']): ?><div class="empty-state py-3"><i class="bi bi-tags"></i>No category budgets yet.</div><?php endif; ?>
  </div>
</div>
<div class="col-lg-4"><div class="cq-card">
  <h5 class="mb-3">Set a budget (LKR)</h5>
  <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="set"><input type="hidden" name="month" value="<?= e($month) ?>">
    <div class="mb-3"><label class="form-label">Applies to</label>
      <select name="category_id" class="form-select"><option value="">Overall monthly budget</option>
      <?php foreach ($expCats as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="mb-3"><label class="form-label">Amount</label><input type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
    <button class="btn btn-primary w-100">Save budget</button>
  </form>
  <hr><p class="small text-muted mb-0">Warning at <strong>80%</strong>, exceeded at <strong>100%</strong>. Budgets track LKR expenses only; other currencies are never mixed in.</p>
</div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
