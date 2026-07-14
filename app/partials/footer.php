<?php $b = $assets ?? ''; ?>
</main>

<footer class="footer">
  <div class="container footer__inner">
    <a class="logo" href="<?= $b ?>index.php">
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
      <a href="#" aria-label="YouTube"><svg viewBox="0 0 24 24"><rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.5 5 2.5-5 2.5Z"/></svg></a>
    </div>

    <p class="footer__copy">© 2026 Shinobi. All rights reserved. <span class="jp">忍</span></p>
  </div>
</footer>

<script src="<?= $b ?>assets/js/main.js"></script>
</body>
</html>
