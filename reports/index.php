<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();
$all = load_transactions($uid);
$month = clean('month', 'GET'); if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');
$year = (int)($_GET['year'] ?? date('Y')); if ($year < 2000 || $year > 2100) $year = (int)date('Y');
$currency = clean('currency', 'GET'); if (!isset(CURRENCIES[$currency])) $currency = 'LKR';

$daily = ExpenseCalculator::dailySummary($all, $month, $currency);
$yearly = ExpenseCalculator::yearlySummary($all, $year, $currency);
$cat = ExpenseCalculator::categorySpending($all, $month, $currency); arsort($cat);
$mIncome = ExpenseCalculator::monthlyIncome($all, $month, $currency);
$mExpense = ExpenseCalculator::monthlyExpenses($all, $month, $currency);
$yInc = array_sum(array_column($yearly, 'income')); $yExp = array_sum(array_column($yearly, 'expense'));

$sv = db()->prepare('SELECT COALESCE(SUM(target_amount),0) AS target, COUNT(*) AS goals,
   COALESCE((SELECT SUM(amount) FROM savings_contributions WHERE user_id = ?),0) AS saved FROM savings_goals WHERE user_id = ?');
$sv->execute([$uid, $uid]); $sv = $sv->fetch();

$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$useCharts = true; $pageTitle = 'Reports & Analytics'; $active = 'reports';
require __DIR__ . '/../includes/header.php';
?>
<script>window.CQ_CHARTS = <?= json_encode([
  'daily' => ['labels' => array_map(fn($d) => substr($d, 8), array_keys($daily)), 'income' => array_column($daily, 'income'), 'expense' => array_column($daily, 'expense')],
  'yearly' => ['labels' => $months, 'income' => array_column($yearly, 'income'), 'expense' => array_column($yearly, 'expense')],
  'reportCategory' => ['labels' => array_keys($cat), 'data' => array_values($cat)],
], JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>

<form method="get" class="cq-card mb-4 row g-2 align-items-end">
  <div class="col-md-3"><label class="form-label">Month</label><input type="month" name="month" value="<?= e($month) ?>" class="form-control"></div>
  <div class="col-md-2"><label class="form-label">Year</label><input type="number" name="year" value="<?= $year ?>" class="form-control" min="2000" max="2100"></div>
  <div class="col-md-2"><label class="form-label">Currency</label><select name="currency" class="form-select"><?php foreach (CURRENCIES as $c => $s): ?><option <?= $c === $currency ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Update</button></div>
</form>

<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon green"><i class="bi bi-graph-up-arrow"></i></div><div><div class="stat-label">Income (<?= e($month) ?>)</div><div class="stat-value"><?= e(money($mIncome, $currency)) ?></div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon red"><i class="bi bi-graph-down-arrow"></i></div><div><div class="stat-label">Spending (<?= e($month) ?>)</div><div class="stat-value"><?= e(money($mExpense, $currency)) ?></div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon navy"><i class="bi bi-calendar-check"></i></div><div><div class="stat-label">Net <?= $year ?></div><div class="stat-value"><?= e(money($yInc - $yExp, $currency)) ?></div></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon gold"><i class="bi bi-piggy-bank"></i></div><div><div class="stat-label">Savings goals</div><div class="stat-value"><?= e(money($sv['saved'])) ?></div><small class="text-muted">of <?= e(money($sv['target'])) ?> · <?= (int)$sv['goals'] ?> goal(s)</small></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7"><div class="cq-card"><h5>Daily summary · <?= e(date('F Y', strtotime($month . '-01'))) ?></h5>
    <?php if ($daily): ?><div class="chart-box"><canvas id="dailyChart"></canvas></div><?php else: ?><div class="empty-state"><i class="bi bi-graph-up"></i>No data for this month.</div><?php endif; ?></div></div>
  <div class="col-lg-5"><div class="cq-card"><h5>Category breakdown</h5>
    <?php if ($cat): ?><div class="chart-box"><canvas id="reportCategoryChart"></canvas></div>
      <table class="table table-sm mt-3 mb-0"><?php foreach ($cat as $n => $v): ?><tr><td><?= e($n) ?></td><td class="text-end"><?= e(money($v, $currency)) ?></td><td class="text-end text-muted"><?= $mExpense > 0 ? round($v / $mExpense * 100) : 0 ?>%</td></tr><?php endforeach; ?></table>
    <?php else: ?><div class="empty-state"><i class="bi bi-pie-chart"></i>No expenses this month.</div><?php endif; ?></div></div>
  <div class="col-12"><div class="cq-card"><h5>Yearly summary · <?= $year ?> <small class="text-muted fw-normal">income vs expenses</small></h5><div class="chart-box"><canvas id="yearlyChart"></canvas></div>
    <div class="table-responsive mt-3"><table class="table cq-table"><thead><tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Net</th></tr></thead><tbody>
      <?php foreach ($yearly as $m => $v): ?><tr><td><?= $months[$m - 1] ?></td><td class="text-end amount-income"><?= e(money($v['income'], $currency)) ?></td><td class="text-end amount-expense"><?= e(money($v['expense'], $currency)) ?></td><td class="text-end"><?= e(money($v['income'] - $v['expense'], $currency)) ?></td></tr><?php endforeach; ?>
      <tr class="fw-bold"><td>Total</td><td class="text-end"><?= e(money($yInc, $currency)) ?></td><td class="text-end"><?= e(money($yExp, $currency)) ?></td><td class="text-end"><?= e(money($yInc - $yExp, $currency)) ?></td></tr></tbody></table></div></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
