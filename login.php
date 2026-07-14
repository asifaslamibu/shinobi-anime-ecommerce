<?php
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/auth.php';

boot_session();
$next = (string) ($_GET['next'] ?? 'account.php');

// only allow redirects back into this app — never to an attacker's domain
if (!preg_match('#^[a-z0-9_\-./?=&%]+$#i', $next) || str_contains($next, '//')) {
    $next = 'account.php';
}

if (is_logged_in()) {
    header('Location: ' . $next);
    exit;
}

$msg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    [$ok, $msg] = login_user(
        (string) ($_POST['email'] ?? ''),
        (string) ($_POST['password'] ?? '')
    );
    if ($ok) {
        header('Location: ' . $next);
        exit;
    }
}

$pageTitle = 'Sign In — SHINOBI';
$current   = 'Account';
require __DIR__ . '/app/partials/header.php';
?>

<div class="container auth">
  <div class="auth__box">
    <span class="eyebrow">Welcome back</span>
    <h1 class="display">Sign <span class="accent">In</span></h1>
    <p class="auth__sub">Pick up where you left off.</p>

    <?php if ($msg): ?><p class="alert alert--err"><?= e($msg) ?></p><?php endif; ?>

    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>
        <span>Email</span>
        <input type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>" />
      </label>
      <label>
        <span>Password</span>
        <input type="password" name="password" required />
      </label>

      <button class="btn btn--primary btn--lg magnetic" type="submit">Sign in</button>
    </form>

    <p class="auth__alt">New here? <a href="register.php">Create an account</a></p>
  </div>
</div>

<?php require __DIR__ . '/app/partials/footer.php'; ?>
