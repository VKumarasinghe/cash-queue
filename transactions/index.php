<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();

$q = [
    'q' => clean('q', 'GET'), 'type' => clean('type', 'GET'), 'category_id' => clean('category_id', 'GET'),
    'date_from' => clean('date_from', 'GET'), 'date_to' => clean('date_to', 'GET'),
    'sort' => clean('sort', 'GET') ?: 'date', 'dir' => clean('dir', 'GET') ?: 'desc',
];
$all = load_transactions($uid);                 // dynamic list (PHP array) of this user's transactions
$rows = transaction_pipeline($all, $q);         // filter -> linear search -> bubble sort
$total = count($rows);

$perPage = 15;
$pages = max(1, (int)ceil($total / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$view = array_slice($rows, ($page - 1) * $perPage, $perPage);

$categories = load_categories($uid);
$stack = new TransactionStack(db(), $uid);
$recent = $stack->listDetails(5);
$qs = function (array $extra = []) use ($q) { return http_build_query(array_filter(array_merge($q, $extra), fn($v) => $v !== '' && $v !== null)); };
$hasFilters = $q['q'] || $q['type'] || $q['category_id'] || $q['date_from'] || $q['date_to'];

$pageTitle = 'Transactions'; $active = 'transactions';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
<div class="col-xl-9">
  <div class="cq-card mb-4">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-4"><label class="form-label">Search title <span class="text-muted fw-normal">(or #ID)</span></label>
        <input name="q" class="form-control" value="<?= e($q['q']) ?>" placeholder="e.g. grocer or #12"></div>
      <div class="col-md-2 col-6"><label class="form-label">Type</label>
        <select name="type" class="form-select"><option value="">All</option>
        <?php foreach (TX_TYPES as $t): ?><option <?= $q['type'] === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3 col-6"><label class="form-label">Category</label>
        <select name="category_id" class="form-select"><option value="">All</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (string)$q['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= e(substr($c['type'], 0, 3)) ?>)</option><?php endforeach; ?></select></div>
      <div class="col-md-3 col-6"><label class="form-label">Sort by</label>
        <select name="sort" class="form-select">
          <option value="date" <?= $q['sort'] === 'date' ? 'selected' : '' ?>>Date</option>
          <option value="amount" <?= $q['sort'] === 'amount' ? 'selected' : '' ?>>Amount</option></select></div>
      <div class="col-md-3 col-6"><label class="form-label">From</label><input type="date" name="date_from" value="<?= e($q['date_from']) ?>" class="form-control"></div>
      <div class="col-md-3 col-6"><label class="form-label">To</label><input type="date" name="date_to" value="<?= e($q['date_to']) ?>" class="form-control"></div>
      <div class="col-md-2 col-6"><label class="form-label">Order</label>
        <select name="dir" class="form-select"><option value="desc" <?= $q['dir'] === 'desc' ? 'selected' : '' ?>>High → Low / Newest</option><option value="asc" <?= $q['dir'] === 'asc' ? 'selected' : '' ?>>Low → High / Oldest</option></select></div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Apply</button>
        <?php if ($hasFilters): ?><a class="btn btn-light" href="index.php">Reset</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="cq-card p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 border-bottom">
      <div><strong><?= $total ?></strong> transaction<?= $total === 1 ? '' : 's' ?>
        <span class="algo-badge ms-2" title="Custom algorithms used for this list"><i class="bi bi-cpu me-1"></i>Filter + Linear Search + Bubble Sort</span></div>
      <div class="d-flex gap-2">
        <a href="export.php?<?= e($qs()) ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-download me-1"></i>Export CSV</a>
        <a href="create.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Transaction</a>
      </div>
    </div>
    <div class="table-responsive">
    <table class="table cq-table">
      <thead><tr><th>#</th><th>Date</th><th>Title</th><th>Category</th><th>Method</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($view as $t): $sign = $t['type'] === 'Income' ? '+' : ($t['type'] === 'Expense' ? '-' : ''); ?>
        <tr>
          <td class="text-muted"><?= (int)$t['id'] ?></td>
          <td class="text-nowrap"><?= e(date('d M Y', strtotime($t['transaction_date']))) ?></td>
          <td><?= e($t['title']) ?> <span class="badge-type badge-<?= e($t['type']) ?> ms-1"><?= e($t['type']) ?></span>
            <?php if ($t['receipt_path']): ?><a href="receipt.php?id=<?= (int)$t['id'] ?>" target="_blank" title="View receipt"><i class="bi bi-paperclip"></i></a><?php endif; ?></td>
          <td><?= e($t['category_name'] ?? '—') ?></td>
          <td class="text-nowrap"><?= e($t['payment_method']) ?></td>
          <td class="text-end text-nowrap amount-<?= strtolower($t['type']) ?>"><?= $sign . e(money($t['amount'], $t['currency'])) ?></td>
          <td class="text-end text-nowrap">
            <a href="edit.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" action="delete.php" class="d-inline" data-confirm="Delete this transaction? You can undo it afterwards.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
              <button class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$view): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>No transactions found.<br><a href="create.php">Add your first transaction</a></div></td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php if ($pages > 1): ?>
    <nav class="p-3"><ul class="pagination pagination-sm justify-content-center mb-0">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e($qs(['page' => $p])) ?>"><?= $p ?></a></li>
      <?php endfor; ?></ul></nav>
    <?php endif; ?>
  </div>
</div>

<div class="col-xl-3">
  <div class="cq-card stack-box">
    <h5><i class="bi bi-layers me-2 text-warning"></i>Recovery Stack <span class="algo-badge">LIFO</span></h5>
    <p class="small text-muted mb-2">Deleted transactions are pushed here. Undo pops the most recent one.</p>
    <p class="small mb-2">Size: <strong><?= $stack->size() ?></strong></p>
    <?php if ($recent): ?>
      <ul class="list-unstyled small mb-3">
      <?php foreach ($recent as $i => $r): ?>
        <li class="py-1 border-bottom"><?= $i === 0 ? '<span class="badge bg-warning text-dark me-1">TOP</span>' : '' ?><?= e($r['title']) ?>
          <span class="text-muted">· <?= e(money($r['amount'], $r['currency'])) ?></span></li>
      <?php endforeach; ?></ul>
      <form method="post" action="delete.php"><?= csrf_field() ?><input type="hidden" name="action" value="undo">
        <button class="btn btn-gold w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Undo last delete</button></form>
    <?php else: ?><p class="small text-muted mb-0">Stack is empty. Nothing to undo.</p><?php endif; ?>
  </div>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
