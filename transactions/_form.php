<?php
// Shared add/edit form. Expects $tx (array), $categories (array), $errors (array), $submitLabel
$cur = $tx['currency'] ?? DEFAULT_CURRENCY;
?>
<?php foreach ($errors as $er): ?><div class="alert alert-danger cq-alert py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-4"><label class="form-label">Type</label>
      <select name="type" id="txType" class="form-select" required>
        <?php foreach (TX_TYPES as $t): ?><option <?= ($tx['type'] ?? 'Expense') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-8"><label class="form-label">Title</label>
      <input name="title" class="form-control" maxlength="120" required value="<?= e($tx['title'] ?? '') ?>" placeholder="e.g. Keells weekly groceries"></div>
    <div class="col-md-4"><label class="form-label">Amount</label>
      <input type="number" step="0.01" min="0.01" name="amount" class="form-control" required value="<?= e($tx['amount'] ?? '') ?>"></div>
    <div class="col-md-4"><label class="form-label">Currency</label>
      <select name="currency" class="form-select"><?php foreach (CURRENCIES as $c => $s): ?><option <?= $cur === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Date</label>
      <input type="date" name="transaction_date" class="form-control" required value="<?= e($tx['transaction_date'] ?? date('Y-m-d')) ?>"></div>
    <div class="col-md-6" id="categoryWrap"><label class="form-label">Category</label>
      <select name="category_id" id="txCategory" class="form-select" data-selected="<?= e($tx['category_id'] ?? '') ?>">
        <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" data-type="<?= e($c['type']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="col-md-6"><label class="form-label">Payment method</label>
      <select name="payment_method" class="form-select"><?php foreach (PAYMENT_METHODS as $p): ?><option <?= ($tx['payment_method'] ?? 'Cash') === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
      <textarea name="description" rows="2" class="form-control" maxlength="1000"><?= e($tx['description'] ?? '') ?></textarea></div>
    <div class="col-12"><label class="form-label">Receipt <span class="text-muted fw-normal">(optional, JPG/PNG/PDF, max 2MB)</span></label>
      <input type="file" name="receipt" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
      <?php if (!empty($tx['receipt_path'])): ?><div class="form-text">Current receipt attached. Upload a new file to replace it.</div><?php endif; ?></div>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-primary px-4"><?= e($submitLabel) ?></button>
    <a href="<?= url('transactions/index.php') ?>" class="btn btn-light">Cancel</a>
  </div>
</form>
