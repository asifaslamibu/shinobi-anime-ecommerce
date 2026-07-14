<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/auth.php';

boot_session();
if (is_logged_in()) {
    header('Location: account.php');
    exit;
}

$msg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    [$ok, $msg] = register_user(
        (string) ($_POST['name'] ?? ''),
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['password'] ?? ''),
        (string) ($_POST['password2'] ?? '')
    );
    if ($ok) {
        header('Location: account.php');
        exit;
    }
}

$pageTitle = 'Create Account — SHINOBI';
$current   = 'Account';
require __DIR__ . '/app/partials/header.php';
?>

<div class="container auth">
  <div class="auth__box">
    <span class="eyebrow">Join the family</span>
    <h1 class="display">Create <span class="accent">Account</span></h1>
    <p class="auth__sub">Track your orders, save your details, get early access to drops.</p>

    <?php if ($msg): ?><p class="alert alert--err"><?= e($msg) ?></p><?php endif; ?>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>
        <span>Full name</span>
        <input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>" />
      </label>
      <label>
        <span>Email</span>
        <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" />
      </label>
      <label>
        <span>Password</span>
        <input type="password" name="password" required minlength="8" placeholder="At least 8 characters" />
      </label>
      <label>
        <span>Confirm password</span>
        <input type="password" name="password2" required minlength="8" />
      </label>

      <button class="btn btn--primary btn--lg magnetic" type="submit">Create account</button>
    </form>

    <p class="auth__alt">Already have an account? <a href="login.php">Sign in</a></p>
  </div>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
