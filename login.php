<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(clean('email'));
    $password = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email and password.';
    } else {
        $st = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($password, $u['password_hash'])) {   // verify hashed password
            login_user((int)$u['id']);
            redirect('dashboard/index.php');
        }
        $error = 'Invalid email or password.';
    }
}
$pageTitle = 'Login'; $public = true;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <div class="auth-brand"><img src="<?= url('assets/images/logo.svg') ?>" width="64" alt="CQ"><strong>CASH QUEUE</strong><small><?= e(APP_TAGLINE) ?></small></div>
  <?php require __DIR__ . '/includes/flash.php'; ?>
  <?php if ($error): ?><div class="alert alert-danger cq-alert"><i class="bi bi-x-octagon-fill me-2"></i><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus></div>
    <div class="mb-4"><label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required></div>
    <button class="btn btn-primary w-100 py-2">Log In</button>
  </form>
  <p class="text-center mt-4 mb-0 small">New to Cash Queue? <a href="<?= url('register.php') ?>">Create an account</a></p>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
