<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$uid = user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = clean('action');
    $name = clean('name'); $type = clean('type'); $id = (int)($_POST['id'] ?? 0);
    if ($action === 'add' || $action === 'edit') {
        if ($name === '' || mb_strlen($name) > 60) { flash('danger', 'Category name is required (max 60 characters).'); redirect('categories/index.php'); }
        if ($action === 'add') {
            if (!in_array($type, ['Income', 'Expense'], true)) { flash('danger', 'Invalid category type.'); redirect('categories/index.php'); }
            $dup = db()->prepare('SELECT id FROM categories WHERE name = ? AND type = ? AND (user_id IS NULL OR user_id = ?)');
            $dup->execute([$name, $type, $uid]);
            if ($dup->fetch()) { flash('warning', 'That category already exists.'); redirect('categories/index.php'); }
            db()->prepare('INSERT INTO categories (user_id, name, type) VALUES (?,?,?)')->execute([$uid, $name, $type]);
            flash('success', 'Category "' . $name . '" created.');
        } else {
            $st = db()->prepare('UPDATE categories SET name = ? WHERE id = ? AND user_id = ? AND is_default = 0');   // custom only, own only
            $st->execute([$name, $id, $uid]);
            flash($st->rowCount() ? 'success' : 'warning', $st->rowCount() ? 'Category updated.' : 'Nothing changed.');
        }
    } elseif ($action === 'delete') {
        $used = db()->prepare('SELECT (SELECT COUNT(*) FROM transactions WHERE category_id = ? AND user_id = ?) + (SELECT COUNT(*) FROM budgets WHERE category_id = ? AND user_id = ?)');
        $used->execute([$id, $uid, $id, $uid]);
        if ((int)$used->fetchColumn() > 0) {
            flash('danger', 'This category is in use by transactions or budgets and cannot be deleted.');
        } else {
            $st = db()->prepare('DELETE FROM categories WHERE id = ? AND user_id = ? AND is_default = 0');
            $st->execute([$id, $uid]);
            flash($st->rowCount() ? 'success' : 'danger', $st->rowCount() ? 'Category deleted.' : 'Default categories cannot be deleted.');
        }
    }
    redirect('categories/index.php');
}
$cats = load_categories($uid);
$editId = (int)($_GET['edit'] ?? 0);
$pageTitle = 'Categories'; $active = 'categories';
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4"><div class="cq-card">
    <h5 class="mb-3"><i class="bi bi-plus-circle me-2"></i>New custom category</h5>
    <form method="post" class="needs-validation" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" maxlength="60" required></div>
      <div class="mb-3"><label class="form-label">Type</label><select name="type" class="form-select"><option>Expense</option><option>Income</option></select></div>
      <button class="btn btn-primary w-100">Create category</button>
    </form>
  </div></div>
  <div class="col-lg-8">
  <?php foreach (['Expense', 'Income'] as $type): ?>
    <div class="cq-card mb-4"><h5 class="mb-3"><?= $type ?> categories</h5>
      <div class="table-responsive"><table class="table cq-table"><thead><tr><th>Name</th><th>Kind</th><th class="text-end">Actions</th></tr></thead><tbody>
      <?php foreach ($cats as $c): if ($c['type'] !== $type) continue; ?>
        <tr><td>
          <?php if ($editId === (int)$c['id'] && !$c['is_default']): ?>
            <form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <input name="name" class="form-control form-control-sm" value="<?= e($c['name']) ?>" maxlength="60" required>
              <button class="btn btn-sm btn-primary">Save</button><a class="btn btn-sm btn-light" href="index.php">Cancel</a></form>
          <?php else: echo e($c['name']); endif; ?></td>
          <td><?= $c['is_default'] ? '<span class="badge bg-secondary-subtle text-secondary">Default</span>' : '<span class="badge bg-success-subtle text-success">Custom</span>' ?></td>
          <td class="text-end"><?php if (!$c['is_default']): ?>
            <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline" data-confirm="Delete this category?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
          <?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
  <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
