<?php
/**
 * Home.
 * The layout is untouched — every stack below just gets real products from
 * the database instead of hard-coded titles.
 */
require __DIR__ . '/app/catalog.php';
require __DIR__ . '/app/cart.php';

boot_session();

/* newsletter — a real POST that writes a real row */
$subMsg = '';
$subErr = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['email'])) {
    csrf_check();
    $email = trim((string) $_POST['email']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $subMsg = 'Please enter a valid email address.';
        $subErr = true;
    } else {
        db()->prepare('INSERT IGNORE INTO subscribers (email) VALUES (?)')->execute([$email]);
        $subMsg = 'Welcome to the family. Check your inbox, shinobi.';
    }
}

$stats       = stats();
$mangaPicks  = productsInCategory('manga', 3);
$novelPicks  = productsInCategory('books', 4);          // fills the Novels shelf
$arrivals    = newArrivals(3);

/* The newest products in the catalogue ARE collectibles, so a plain
   "newest 3 collectibles" query returned the same rows as New Arrivals and
   both cards showed identical covers. Skip past the ones already on screen. */
$bluePicks   = array_slice(productsInCategory('collectibles', 6), 3, 3);
$me          = current_user();
$nCart       = cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>SHINOBI — Discover. Read. Believe.</title>
<meta name="description" content="Premium manga, light novels, Blue Lock collection and exclusive anime merch. 100% original, worldwide shipping." />

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;700&display=swap" rel="stylesheet">

<link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>

<!-- ambient fire embers -->
<canvas id="embers" aria-hidden="true"></canvas>
<div class="cursor-glow" aria-hidden="true"></div>

<!-- ============ NAV ============ -->
<header class="nav" id="nav">
  <div class="nav__inner">
    <a class="logo" href="#" aria-label="Shinobi home">
      <svg viewBox="0 0 40 40" class="logo__mark" aria-hidden="true">
        <path d="M20 3c9.4 0 17 7.6 17 17s-7.6 17-17 17S3 29.4 3 20 10.6 3 20 3Zm0 4a13 13 0 0 0-9.2 22.2C13.4 22.9 18.6 19 25 19c2.4 0 4.7.5 6.8 1.5A13 13 0 0 0 20 7Z"/>
        <circle cx="20" cy="20" r="3.4"/>
      </svg>
      <span class="logo__text">SHINOBI</span>
    </a>

    <nav class="nav__links" aria-label="Primary">
      <a href="index.php" class="is-active">Home</a>
      <a href="shop.php?cat=manga">Manga</a>
      <a href="shop.php?cat=books">Novels</a>
      <a href="shop.php?cat=collectibles">Bluelock</a>
      <a href="shop.php">Merch</a>
      <a href="shop.php?sort=new">New Arrivals</a>
      <a href="#contact">Contact</a>
    </nav>

    <div class="nav__actions">
      <a class="icon-btn" href="<?= $me ? 'account.php' : 'login.php' ?>"
         aria-label="<?= $me ? 'My account' : 'Sign in' ?>">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
      </a>
      <a class="icon-btn" href="shop.php" aria-label="Search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg>
      </a>
      <a class="icon-btn icon-btn--cart" href="cart.php" aria-label="Cart, <?= $nCart ?> items">
        <svg viewBox="0 0 24 24"><path d="M3 4h2l2.6 11.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>
        <?php if ($nCart): ?><span class="cart-dot"><?= $nCart ?></span><?php endif; ?>
      </a>
      <button class="burger" id="burger" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main>

<!-- ============ HERO ============ -->
<section class="hero" id="hero">
  <div class="hero__bg" data-parallax="0.18"></div>
  <div class="hero__chakra" data-parallax="0.32"></div>
  <div class="hero__char" data-parallax="0.08" role="img" aria-label="Ninja hero artwork"></div>
  <div class="hero__vignette"></div>

  <div class="hero__content container">
    <div class="hero__copy">
      <h1 class="hero__title reveal">
        <span class="line">Discover. Read.</span>
        <span class="line hero__title--accent">Believe.</span>
      </h1>
      <p class="hero__sub reveal" data-delay="1">
        Find Your Next Adventure in<br>Manga, Novels &amp; More.
      </p>

      <ul class="hero__cats reveal" data-delay="2">
        <li>
          <span class="cat__icon"><svg viewBox="0 0 24 24"><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H11v18H5.5A2.5 2.5 0 0 1 3 18.5Z"/><path d="M21 5.5A2.5 2.5 0 0 0 18.5 3H13v18h5.5a2.5 2.5 0 0 0 2.5-2.5Z"/></svg></span>
          <strong>Manga</strong><em>Latest &amp; Popular</em>
        </li>
        <li>
          <span class="cat__icon"><svg viewBox="0 0 24 24"><path d="M5 3h11l4 4v14H5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg></span>
          <strong>Novels</strong><em>Bestsellers</em>
        </li>
        <li>
          <span class="cat__icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M3.5 8.5h17M3.5 15.5h17"/></svg></span>
          <strong>Bluelock</strong><em>Collection</em>
        </li>
        <li>
          <span class="cat__icon"><svg viewBox="0 0 24 24"><path d="M8 3 4 5v5h3v11h10V10h3V5l-4-2a4 4 0 0 1-8 0Z"/></svg></span>
          <strong>Merch</strong><em>Exclusive</em>
        </li>
      </ul>

      <a href="shop.php" class="btn btn--primary btn--lg magnetic reveal" data-delay="3">Shop Now</a>

      <ul class="hero__trust reveal" data-delay="4">
        <li><svg viewBox="0 0 24 24"><path d="m12 3 2.5 5.2 5.5.8-4 4 1 5.6L12 16l-5 2.6 1-5.6-4-4 5.5-.8Z"/></svg>100% Original</li>
        <li><svg viewBox="0 0 24 24"><path d="M2 7h11v9H2zM13 10h5l3 3v3h-8z"/><circle cx="6" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/></svg>Worldwide Shipping</li>
        <li><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>Secure Checkout</li>
      </ul>
    </div>
  </div>
</section>

<!-- ============ VALUE STRIP ============ -->
<section class="container">
  <ul class="strip reveal">
    <li>
      <span class="strip__icon"><svg viewBox="0 0 24 24"><path d="M4 4h11l5 5v11H4z"/><path d="M8 10h8M8 14h6"/></svg></span>
      <div><strong>Wide Selection</strong><em><?= number_format($stats['products']) ?> titles</em></div>
    </li>
    <li>
      <span class="strip__icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5a3 3 0 0 0-5 2c0 3 5 1.5 5 4a3 3 0 0 1-5 1.7M12 6v12"/></svg></span>
      <div><strong>Best Prices</strong><em>Affordable for everyone</em></div>
    </li>
    <li>
      <span class="strip__icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg></span>
      <div><strong>Fast Delivery</strong><em>Quick &amp; Reliable</em></div>
    </li>
    <li>
      <span class="strip__icon"><svg viewBox="0 0 24 24"><path d="M12 3 4 6.5V12c0 5 3.4 8.2 8 9 4.6-.8 8-4 8-9V6.5Z"/><path d="m9 12 2 2 4-4"/></svg></span>
      <div><strong>Safe Packaging</strong><em>Carefully packed</em></div>
    </li>
  </ul>
</section>

<!-- ============ BENTO: MANGA + BLUELOCK ============ -->
<section class="container bento">

  <!-- MANGA -->
  <article class="card card--manga reveal" id="manga">
    <div class="card__art kenburns"></div>
    <div class="card__glow"></div>
    <div class="card__body">
      <h2 class="display">Manga<br><span class="accent">Collection</span></h2>
      <p>From timeless classics to<br>the latest hits.</p>
      <a href="#" class="btn btn--primary magnetic">Explore Manga</a>
    </div>
    <div class="stack stack--manga" data-tilt>
      <?php foreach ($mangaPicks as $i => $mp): ?>
        <a class="vol vol--p vol--<?= ['a','b','c'][$i] ?>"
           href="product.php?slug=<?= e($mp['slug']) ?>"
           title="<?= e($mp['name']) ?>">
          <img src="<?= e($mp['image']) ?>" alt="<?= e($mp['name']) ?>" loading="lazy" />
          <span class="vol__price"><?= money((float) $mp['price']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </article>

  <!-- BLUELOCK -->
  <article class="card card--blue reveal" data-delay="1" id="bluelock">
    <div class="card__art kenburns"></div>
    <div class="card__glow card__glow--blue"></div>
    <div class="card__body">
      <h2 class="display">Bluelock<br><span class="accent accent--blue">Collection</span></h2>
      <p>Unleash your ego.<br>Dominate the game.</p>
      <a href="shop.php?cat=collectibles" class="btn btn--blue magnetic">Explore Bluelock</a>
    </div>
    <div class="stack stack--blue" data-tilt>
      <?php foreach ($bluePicks as $bp): ?>
        <a class="vol vol--bl vol--p" href="product.php?slug=<?= e($bp['slug']) ?>"
           title="<?= e($bp['name']) ?>">
          <img src="<?= e($bp['image']) ?>" alt="<?= e($bp['name']) ?>" loading="lazy" />
          <span class="vol__price"><?= money((float) $bp['price']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </article>

  <!-- NOVELS -->
  <article class="card card--novels card--wide reveal" id="novels">
    <div class="card__art kenburns"></div>
    <div class="card__glow"></div>
    <div class="card__body">
      <h2 class="display">Novels &amp;<br><span class="accent">Light Novels</span></h2>
      <p>Dive into captivating<br>stories beyond anime.</p>
      <a href="shop.php?cat=books" class="btn btn--ghost magnetic">Explore Novels</a>
    </div>
    <div class="shelf" data-tilt>
      <?php foreach ($novelPicks as $i => $np): ?>
        <a class="book book--p book--<?= $i + 1 ?>" href="product.php?slug=<?= e($np['slug']) ?>"
           title="<?= e($np['name']) ?>">
          <img src="<?= e($np['image']) ?>" alt="<?= e($np['name']) ?>" loading="lazy" />
          <span class="vol__price"><?= money((float) $np['price']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </article>

  <!-- NEW ARRIVALS -->
  <article class="card card--arrivals card--wide reveal" id="arrivals">
    <div class="card__art kenburns"></div>
    <div class="card__glow"></div>
    <div class="card__body">
      <span class="eyebrow">New Arrivals</span>
      <h2 class="display display--sm">Be The First To Read</h2>
      <p>Check out our latest manga &amp; novel releases.</p>
      <a href="shop.php?sort=new" class="btn btn--primary magnetic">View New Arrivals</a>
    </div>
    <div class="stack stack--arrivals" data-tilt>
      <?php foreach ($arrivals as $i => $ap): ?>
        <a class="vol vol--p vol--<?= ['jjk','csm','tr'][$i] ?>"
           href="product.php?slug=<?= e($ap['slug']) ?>" title="<?= e($ap['name']) ?>">
          <img src="<?= e($ap['image']) ?>" alt="<?= e($ap['name']) ?>" loading="lazy" />
          <span class="vol__price"><?= money((float) $ap['price']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </article>

  <!-- MERCH -->
  <article class="card card--merch reveal" id="merch">
    <div class="card__art kenburns"></div>
    <div class="card__glow"></div>
    <div class="card__body">
      <h2 class="display">Exclusive<br><span class="accent">Merch</span></h2>
      <p>Wear your fandom.<br>Live the anime life.</p>
      <a href="shop.php?cat=collectibles" class="btn btn--ghost magnetic">Shop Merch</a>
    </div>
    <div class="merch-art" data-tilt>
      <div class="tee"></div>
      <div class="figure"></div>
      <div class="mug"></div>
    </div>
  </article>

  <!-- WHY SHOP -->
  <article class="card card--why reveal" data-delay="1">
    <h2 class="why__title">Why Shop With Us?</h2>
    <ul class="why__grid">
      <li>
        <span class="why__icon"><svg viewBox="0 0 24 24"><path d="m12 3 2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4L4.2 8.7l5.4-.8Z"/></svg></span>
        <strong>100% Original</strong>
        <em>Sourced directly from publishers</em>
      </li>
      <li>
        <span class="why__icon"><svg viewBox="0 0 24 24"><path d="M12 3 4 6.5V12c0 5 3.4 8.2 8 9 4.6-.8 8-4 8-9V6.5Z"/><path d="M12 9v4"/><circle cx="12" cy="16" r=".6"/></svg></span>
        <strong>Secure Payment</strong>
        <em>Multiple safe payment options</em>
      </li>
      <li>
        <span class="why__icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.7 4 5.7 4 9s-1.4 6.3-4 9c-2.6-2.7-4-5.7-4-9s1.4-6.3 4-9Z"/></svg></span>
        <strong>Worldwide Shipping</strong>
        <em>We deliver to your doorstep</em>
      </li>
      <li>
        <span class="why__icon"><svg viewBox="0 0 24 24"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2.5" y="13" width="4" height="6" rx="2"/><rect x="17.5" y="13" width="4" height="6" rx="2"/></svg></span>
        <strong>Support 24/7</strong>
        <em>We're here to help you</em>
      </li>
    </ul>
  </article>
</section>

<!-- ============ NEWSLETTER ============ -->
<section class="ninja reveal" id="contact">
  <div class="ninja__bg" data-parallax="0.12"></div>
  <div class="ninja__eyes"></div>
  <div class="container ninja__inner">
    <div class="ninja__copy">
      <h2 class="display display--lg">Join Our <span class="accent">Ninja Family</span></h2>
      <p>Subscribe to get special offers, early access,<br>and exclusive deals!</p>
      <!-- a real POST now. The id is dropped so main.js no longer hijacks the
           submit and fakes a success message without saving anything. -->
      <form class="subscribe" method="post" action="index.php#contact">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Enter your email" aria-label="Email address" required />
        <button type="submit" class="btn btn--primary magnetic">Subscribe</button>
      </form>
      <p class="subscribe__msg <?= $subErr ? 'is-error' : '' ?>" role="status"><?= e($subMsg) ?></p>
    </div>

    <ul class="ninja__perks">
      <li><span><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M9 12h6M12 9v6"/></svg></span>Exclusive Deals</li>
      <li><span><svg viewBox="0 0 24 24"><path d="M5 3h11l4 4v14H5z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg></span>New Releases</li>
      <li><span><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg></span>Member Only Discounts</li>
    </ul>
  </div>
</section>

</main>

<!-- ============ FOOTER ============ -->
<footer class="footer">
  <div class="container footer__inner">
    <a class="logo" href="#">
      <svg viewBox="0 0 40 40" class="logo__mark" aria-hidden="true">
        <path d="M20 3c9.4 0 17 7.6 17 17s-7.6 17-17 17S3 29.4 3 20 10.6 3 20 3Zm0 4a13 13 0 0 0-9.2 22.2C13.4 22.9 18.6 19 25 19c2.4 0 4.7.5 6.8 1.5A13 13 0 0 0 20 7Z"/>
        <circle cx="20" cy="20" r="3.4"/>
      </svg>
      <span class="logo__text">SHINOBI</span>
    </a>

    <div class="footer__social">
      <span>Follow Us</span>
      <a href="#" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8h3V5h-3a4 4 0 0 0-4 4v2H8v3h2v7h3v-7h3l1-3h-4V9a1 1 0 0 1 1-1Z"/></svg></a>
      <a href="#" aria-label="Instagram"><svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r="1"/></svg></a>
      <a href="#" aria-label="Twitter"><svg viewBox="0 0 24 24"><path d="M21 6.3a7 7 0 0 1-2.1.6 3.6 3.6 0 0 0 1.6-2 7.3 7.3 0 0 1-2.3.9A3.6 3.6 0 0 0 12 8.9a10.3 10.3 0 0 1-7.5-3.8 3.6 3.6 0 0 0 1.1 4.8 3.5 3.5 0 0 1-1.6-.5 3.6 3.6 0 0 0 2.9 3.6 3.6 3.6 0 0 1-1.6.1 3.6 3.6 0 0 0 3.4 2.5A7.3 7.3 0 0 1 3 17.1a10.3 10.3 0 0 0 5.6 1.6c6.7 0 10.4-5.6 10.4-10.4v-.5A7.2 7.2 0 0 0 21 6.3Z"/></svg></a>
      <a href="#" aria-label="YouTube"><svg viewBox="0 0 24 24"><rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.5 5 2.5-5 2.5Z"/></svg></a>
      <a href="#" aria-label="TikTok"><svg viewBox="0 0 24 24"><path d="M14 3v10.5a3.5 3.5 0 1 1-3-3.46"/><path d="M14 6a5 5 0 0 0 5 4"/></svg></a>
    </div>

    <p class="footer__copy">© 2026 Shinobi. All rights reserved. <span class="jp">忍</span></p>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
