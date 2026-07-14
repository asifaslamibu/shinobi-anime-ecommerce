<?php
/** Shared chrome. Every page includes this — the nav is never hand-copied. */

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../cart.php';

boot_session();

// Pages in a subfolder (admin/) set $assets = '../' so links still resolve.
$b = $assets ?? '';

$navLinks = [
    'index.php'                 => 'Home',
    'shop.php'                  => 'Shop',
    'shop.php?cat=manga'        => 'Manga',
    'shop.php?cat=books'        => 'Books',
    'shop.php?cat=collectibles' => 'Collectibles',
];
$current = $current ?? '';
$me      = current_user();
$nCart   = cart_count();

// The home page's hero runs under the fixed nav; every other page starts below it.
$mainClass = ($current === 'Home') ? '' : 'shop-main';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?= e($pageTitle ?? 'SHINOBI') ?></title>
<meta name="description" content="<?= e($pageDesc ?? 'Premium manga, light novels and collectibles.') ?>" />

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="<?= $b ?>assets/css/style.css" />
<link rel="stylesheet" href="<?= $b ?>assets/css/shop.css" />
<link rel="stylesheet" href="<?= $b ?>assets/css/app.css" />
</head>
<body>

<canvas id="embers" aria-hidden="true"></canvas>
<div class="cursor-glow" aria-hidden="true"></div>

<header class="nav<?= $current === 'Home' ? '' : ' is-stuck' ?>" id="nav">
  <div class="nav__inner">
    <a class="logo" href="<?= $b ?>index.php" aria-label="Shinobi home">
      <svg viewBox="0 0 40 40" class="logo__mark" aria-hidden="true">
        <path d="M20 3c9.4 0 17 7.6 17 17s-7.6 17-17 17S3 29.4 3 20 10.6 3 20 3Zm0 4a13 13 0 0 0-9.2 22.2C13.4 22.9 18.6 19 25 19c2.4 0 4.7.5 6.8 1.5A13 13 0 0 0 20 7Z"/>
        <circle cx="20" cy="20" r="3.4"/>
      </svg>
      <span class="logo__text">SHINOBI</span>
    </a>

    <nav class="nav__links" aria-label="Primary">
      <?php foreach ($navLinks as $href => $label): ?>
        <a href="<?= $b . e($href) ?>"<?= $current === $label ? ' class="is-active"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="nav__actions">
      <form class="nav__search" action="<?= $b ?>shop.php" method="get" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg>
        <input type="search" name="q" placeholder="Search products" aria-label="Search products"
               value="<?= e($_GET['q'] ?? '') ?>" />
      </form>

      <!-- account -->
      <div class="umenu">
        <a class="icon-btn" href="<?= $b ?><?= $me ? 'account.php' : 'login.php' ?>"
           aria-label="<?= $me ? 'My account' : 'Sign in' ?>">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        </a>
        <div class="umenu__drop">
          <?php if ($me): ?>
            <span class="umenu__hi">Hi, <?= e($me['name']) ?></span>
            <a href="<?= $b ?>account.php">My orders</a>
            <?php if (is_admin()): ?><a href="<?= $b ?>admin/index.php">Admin panel</a><?php endif; ?>
            <a href="<?= $b ?>logout.php">Sign out</a>
          <?php else: ?>
            <a href="<?= $b ?>login.php">Sign in</a>
            <a href="<?= $b ?>register.php">Create account</a>
          <?php endif; ?>
        </div>
      </div>

      <!-- cart -->
      <a class="icon-btn icon-btn--cart" href="<?= $b ?>cart.php" aria-label="Cart, <?= $nCart ?> items">
        <svg viewBox="0 0 24 24"><path d="M3 4h2l2.6 11.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>
        <?php if ($nCart): ?><span class="cart-dot"><?= $nCart ?></span><?php endif; ?>
      </a>

      <button class="burger" id="burger" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main class="<?= e($mainClass) ?>">
