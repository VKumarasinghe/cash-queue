<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
$all = load_transactions($uid);
$month = date('Y-m');

// Summation algorithms (ExpenseCalculator) - all values come from this user's database records
$income = ExpenseCalculator::totalIncome($all);
$expense = ExpenseCalculator::totalExpenses($all);
$balance = ExpenseCalculator::balance($all);
$monthIncome = ExpenseCalculator::monthlyIncome($all, $month);
$monthExpense = ExpenseCalculator::monthlyExpenses($all, $month);
$monthSavings = $monthIncome - $monthExpense;
$byCurrency = ExpenseCalculator::totalsByCurrency($all);

// Budget monitor (New Feature 1)
$st = db()->prepare('SELECT b.*, c.name AS category_name FROM budgets b LEFT JOIN categories c ON c.id = b.category_id WHERE b.user_id = ? AND b.budget_month = ?');
$st->execute([$uid, $month]);
$budget = BudgetMonitor::analyze($all, $st->fetchAll(), $month);
$ov = $budget['overall'];

// Chart data: last 6 months
$labels = $inc = $exp = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("first day of -$i month"));
    $labels[] = date('M Y', strtotime($m . '-01'));
    $inc[] = ExpenseCalculator::monthlyIncome($all, $m);
    $exp[] = ExpenseCalculator::monthlyExpenses($all, $m);
}
$cat = ExpenseCalculator::categorySpending($all, $month);
arsort($cat);

// Upcoming bills via the Queue (FIFO)
$rs = db()->prepare('SELECT * FROM reminders WHERE user_id = ? AND is_completed = 0'); $rs->execute([$uid]);
$bills = (new ReminderQueue($rs->fetchAll()))->serve(4);

$recent = array_slice($all, 0, 6);          // list is already newest first
$useCharts = true;
$pageTitle = 'Dashboard'; $active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<script>window.CQ_CHARTS = <?= json_encode([
  'monthly' => ['labels' => $labels, 'income' => $inc, 'expense' => $exp],
  'category' => ['labels' => array_keys($cat), 'data' => array_values($cat)],
], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>

<?php if ($ov && $ov['status'] !== 'ok'): ?>
<div class="alert alert-<?= $ov['status'] === 'exceeded' ? 'danger' : 'warning' ?> cq-alert">
  <i class="bi bi-exclamation-triangle-fill me-2"></i><strong><?= e($ov['message']) ?></strong>
  You have spent <?= e(money($ov['spent'])) ?> of <?= e(money($ov['limit'])) ?> this month (<?= $ov['utilization'] ?>%).
  <?= $ov['remaining'] >= 0 ? 'Remaining: ' . e(money($ov['remaining'])) . '.' : 'Over budget by ' . e(money(abs($ov['remaining']))) . '.' ?>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-xl-3 col-md-6"><div class="stat-card hero"><div class="stat-icon"><i class="bi bi-wallet2"></i></div><div><div class="stat-label">Total Balance (LKR)</div><div class="stat-value"><?= e(money($balance)) ?></div></div></div></div>
  <div class="col-xl-3 col-md-6"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-arrow-down-circle"></i></div><div><div class="stat-label">Total Income</div><div class="stat-value"><?= e(money($income)) ?></div></div></div></div>
  <div class="col-xl-3 col-md-6"><div class="stat-card"><div class="stat-icon red"><i class="bi bi-arrow-up-circle"></i></div><div><div class="stat-label">Total Expenses</div><div class="stat-value"><?= e(money($expense)) ?></div></div></div></div>
  <div class="col-xl-3 col-md-6"><div class="stat-card"><div class="stat-icon gold"><i class="bi bi-piggy-bank"></i></div><div><div class="stat-label">Savings This Month</div><div class="stat-value <?= $monthSavings < 0 ? 'text-danger' : '' ?>"><?= e(money($monthSavings)) ?></div></div></div></div>
</div>
<?php $others = array_diff_key($byCurrency, ['LKR' => 1]); if ($others): ?>
<div class="alert alert-info cq-alert py-2 small"><i class="bi bi-info-circle me-1"></i>Other currencies are kept separate (not converted):
  <?php foreach ($others as $c => $v): ?><strong><?= e($c) ?></strong> balance <?= e(money($v['balance'], $c)) ?>; <?php endforeach; ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <div class="col-lg-8"><div class="cq-card"><h5>Income vs Expenses <small class="text-muted fw-normal">· last 6 months</small></h5><div class="chart-box"><canvas id="monthlyChart"></canvas></div></div></div>
  <div class="col-lg-4"><div class="cq-card"><h5>Expenses by Category <small class="text-muted fw-normal">· this month</small></h5>
    <?php if ($cat): ?><div class="chart-box"><canvas id="categoryChart"></canvas></div>
    <?php else: ?><div class="empty-state"><i class="bi bi-pie-chart"></i>No expenses this month yet.</div><?php endif; ?></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-4"><div class="cq-card h-100"><h5 class="mb-3">Monthly Budget</h5>
    <?php if ($ov): ?>
      <div class="d-flex justify-content-between small mb-1"><span><?= e(money($ov['spent'])) ?> spent</span><strong><?= $ov['utilization'] ?>%</strong></div>
      <div class="progress mb-2"><div class="progress-bar <?= $ov['status'] ?>" style="width:<?= min(100, $ov['utilization']) ?>%"></div></div>
      <div class="small text-muted mb-3">Budget <?= e(money($ov['limit'])) ?> · Remaining <?= e(money($ov['remaining'])) ?></div>
    <?php else: ?><p class="text-muted small">No overall budget set for <?= date('F') ?>. <a href="<?= url('budgets/index.php') ?>">Set one</a></p><?php endif; ?>
    <?php foreach (array_slice($budget['categories'], 0, 4) as $c): ?>
      <div class="small d-flex justify-content-between"><span><?= e($c['category_name']) ?></span><span class="text-muted"><?= $c['utilization'] ?>%</span></div>
      <div class="progress mb-2" style="height:6px"><div class="progress-bar <?= $c['status'] ?>" style="width:<?= min(100, $c['utilization']) ?>%"></div></div>
    <?php endforeach; ?>
    <a href="<?= url('budgets/index.php') ?>" class="small">Manage budgets →</a></div></div>
  <div class="col-lg-4"><div class="cq-card h-100"><h5 class="mb-3">Upcoming Bills</h5>
    <?php foreach ($bills as $b): $od = $b['due_date'] < date('Y-m-d'); ?>
      <div class="d-flex justify-content-between py-2 border-bottom"><div><strong><?= e($b['title']) ?></strong><br><small class="<?= $od ? 'text-danger' : 'text-muted' ?>"><?= e(date('d M Y', strtotime($b['due_date']))) ?><?= $od ? ' · overdue' : '' ?></small></div>
        <span class="text-muted small"><?= $b['amount'] !== null ? e(money($b['amount'])) : '' ?></span></div>
    <?php endforeach; ?>
    <?php if (!$bills): ?><div class="empty-state py-3"><i class="bi bi-bell-slash"></i>No upcoming bills.</div><?php endif; ?>
    <a href="<?= url('reminders/index.php') ?>" class="small d-block mt-2">All reminders →</a></div></div>
  <div class="col-lg-4"><div class="cq-card h-100"><h5 class="mb-3">Recent Transactions</h5>
    <?php foreach ($recent as $t): ?>
      <div class="d-flex justify-content-between py-2 border-bottom"><div><strong><?= e($t['title']) ?></strong><br><small class="text-muted"><?= e(date('d M', strtotime($t['transaction_date']))) ?> · <?= e($t['category_name'] ?? $t['type']) ?></small></div>
        <span class="amount-<?= strtolower($t['type']) ?> small"><?= $t['type'] === 'Income' ? '+' : ($t['type'] === 'Expense' ? '-' : '') ?><?= e(money($t['amount'], $t['currency'])) ?></span></div>
    <?php endforeach; ?>
    <?php if (!$recent): ?><div class="empty-state py-3"><i class="bi bi-inbox"></i>No transactions yet.<br><a href="<?= url('transactions/create.php') ?>">Add one</a></div><?php endif; ?>
    <a href="<?= url('transactions/index.php') ?>" class="small d-block mt-2">View all →</a></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
