<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();
$errors = [];
$name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name = clean('full_name');
    $email = strtolower(clean('email'));
    $pw = $_POST['password'] ?? '';
    $cf = $_POST['confirm_password'] ?? '';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Name must be 2-100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $errors[] = 'Password needs at least 8 characters with letters and numbers.';
    if ($pw !== $cf) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            $errors[] = 'This email is already registered.';
        } else {
            $ins = db()->prepare('INSERT INTO users (full_name, email, password_hash) VALUES (?,?,?)');
            $ins->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);   // hash the password
            login_user((int)db()->lastInsertId());
            flash('success', 'Welcome to Cash Queue! Start by adding your first transaction.');
            redirect('dashboard/index.php');
        }
    }
}
$pageTitle = 'Register'; $public = true;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <div class="auth-brand"><img src="<?= url('assets/images/logo.svg') ?>" width="64" alt="CQ"><strong>CASH QUEUE</strong><small>Create your free account</small></div>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger cq-alert py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Full name</label><input name="full_name" class="form-control" value="<?= e($name) ?>" required minlength="2" maxlength="100"></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= e($email) ?>" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required minlength="8"><div class="form-text">At least 8 characters, letters and numbers.</div></div>
    <div class="mb-4"><label class="form-label">Confirm password</label><input type="password" name="confirm_password" class="form-control" required><div class="invalid-feedback">Passwords must match.</div></div>
    <button class="btn btn-primary w-100 py-2">Create Account</button>
  </form>
  <p class="text-center mt-4 mb-0 small">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
</div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
