<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$uid = user_id();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = clean('action');
    if ($action === 'profile') {
        $name = clean('full_name'); $email = strtolower(clean('email'));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Name must be 2-100 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
        if (!$errors) {
            $st = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $st->execute([$email, $uid]);
            if ($st->fetch()) $errors[] = 'That email is already used by another account.';
            else {
                db()->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?')->execute([$name, $email, $uid]);
                flash('success', 'Profile updated.'); redirect('profile.php');
            }
        }
    } elseif ($action === 'password') {
        $cur = $_POST['current_password'] ?? ''; $new = $_POST['password'] ?? ''; $cf = $_POST['confirm_password'] ?? '';
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?'); $st->execute([$uid]);
        if (!password_verify($cur, $st->fetchColumn())) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors[] = 'New password needs 8+ characters with letters and numbers.';
        if ($new !== $cf) $errors[] = 'New passwords do not match.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed successfully.'); redirect('profile.php');
        }
    }
}
$u = current_user();
$pageTitle = 'My Profile'; $active = 'profile';
require __DIR__ . '/includes/header.php';
foreach ($errors as $er) echo '<div class="alert alert-danger cq-alert py-2">' . e($er) . '</div>';
?>
<div class="row g-4">
  <div class="col-lg-6"><div class="cq-card">
    <h5 class="mb-3"><i class="bi bi-person me-2"></i>Profile details</h5>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="mb-3"><label class="form-label">Full name</label><input name="full_name" class="form-control" value="<?= e($u['full_name']) ?>" required></div>
      <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($u['email']) ?>" required></div>
      <p class="text-muted small">Member since <?= e(date('d M Y', strtotime($u['created_at']))) ?></p>
      <button class="btn btn-primary">Save changes</button>
    </form>
  </div></div>
  <div class="col-lg-6"><div class="cq-card">
    <h5 class="mb-3"><i class="bi bi-shield-lock me-2"></i>Change password</h5>
    <form method="post" class="needs-validation" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required minlength="8"></div>
      <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="confirm_password" class="form-control" required></div>
      <button class="btn btn-gold">Update password</button>
    </form>
  </div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
