/* ==========================================================================
   SHINOBI — motion layer
   embers · parallax · reveal · magnetic buttons · tilt · nav · form
   ========================================================================== */
(() => {
  'use strict';

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = window.matchMedia('(pointer: fine)').matches;
  const lerp = (a, b, t) => a + (b - a) * t;

  /* ---------- 1. FIRE EMBERS ---------- */
  const canvas = document.getElementById('embers');
  if (canvas && !reduced) {
    const ctx = canvas.getContext('2d');
    let w, h, dpr, embers = [];

    const COLORS = ['#FF7A00', '#FBCB55', '#F47A20', '#FFC94A'];

    const spawn = () => ({
      x: Math.random() * w,
      y: h + Math.random() * h * 0.5,
      r: Math.random() * 2.2 + 0.6,
      vy: -(Math.random() * 0.55 + 0.18),
      vx: (Math.random() - 0.5) * 0.35,
      life: Math.random() * 0.6 + 0.4,
      drift: Math.random() * Math.PI * 2,
      color: COLORS[(Math.random() * COLORS.length) | 0],
    });

    const resize = () => {
      dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = canvas.clientWidth;
      h = canvas.clientHeight;
      canvas.width = w * dpr;
      canvas.height = h * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      const count = Math.round(Math.min(90, (w * h) / 22000));
      embers = Array.from({ length: count }, spawn);
    };

    const tick = () => {
      ctx.clearRect(0, 0, w, h);
      ctx.globalCompositeOperation = 'lighter';

      for (const e of embers) {
        e.drift += 0.012;
        e.x += e.vx + Math.sin(e.drift) * 0.28;
        e.y += e.vy;
        e.life -= 0.0016;

        if (e.y < -20 || e.life <= 0) Object.assign(e, spawn());

        const a = Math.max(0, Math.min(1, e.life)) * 0.75;
        const g = ctx.createRadialGradient(e.x, e.y, 0, e.x, e.y, e.r * 5);
        g.addColorStop(0, e.color);
        g.addColorStop(1, 'rgba(255,122,0,0)');
        ctx.globalAlpha = a;
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.arc(e.x, e.y, e.r * 5, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalAlpha = 1;
      ctx.globalCompositeOperation = 'source-over';
      requestAnimationFrame(tick);
    };

    resize();
    addEventListener('resize', resize, { passive: true });
    requestAnimationFrame(tick);
  }

  /* ---------- 2. CURSOR GLOW ---------- */
  const glow = document.querySelector('.cursor-glow');
  if (glow && fine && !reduced) {
    let tx = 0, ty = 0, cx = 0, cy = 0;
    addEventListener('pointermove', (e) => {
      tx = e.clientX; ty = e.clientY;
      document.body.classList.add('has-cursor');
    }, { passive: true });

    (function follow() {
      cx = lerp(cx, tx, 0.12);
      cy = lerp(cy, ty, 0.12);
      glow.style.transform = `translate3d(${cx}px, ${cy}px, 0)`;
      requestAnimationFrame(follow);
    })();
  }

  /* ---------- 3. PARALLAX ----------
     Offset is measured from the element's own position in the viewport, NOT
     from window.scrollY. Using raw scrollY meant a layer far down the page
     accumulated a huge offset (scrollY 3000 x 0.12 = 360px) and slid its own
     top edge into frame — which is what put a hard seam across the newsletter
     section. This way the offset is 0 when the element is centred and stays
     small and bounded no matter how far down the page it lives. */
  const layers = [...document.querySelectorAll('[data-parallax]')];
  if (layers.length && !reduced) {
    let ticking = false;
    const apply = () => {
      const vh = window.innerHeight;
      for (const el of layers) {
        const depth = parseFloat(el.dataset.parallax) || 0.1;
        const parent = el.parentElement;
        const r = parent.getBoundingClientRect();
        const fromCentre = (r.top + r.height / 2) - vh / 2;
        el.style.transform = `translate3d(0, ${-fromCentre * depth}px, 0)`;
      }
      ticking = false;
    };
    addEventListener('scroll', () => {
      if (!ticking) { ticking = true; requestAnimationFrame(apply); }
    }, { passive: true });
    addEventListener('resize', apply, { passive: true });
    apply();
  }

  /* ---------- 4. SCROLL REVEAL ---------- */
  const revealables = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-in');
          io.unobserve(entry.target);
        }
      }
    }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
    revealables.forEach((el) => io.observe(el));
  } else {
    revealables.forEach((el) => el.classList.add('is-in'));
  }

  /* ---------- 5. MAGNETIC BUTTONS + RIPPLE ---------- */
  document.querySelectorAll('.magnetic').forEach((btn) => {
    if (fine && !reduced) {
      btn.addEventListener('pointermove', (e) => {
        const r = btn.getBoundingClientRect();
        const mx = e.clientX - r.left - r.width / 2;
        const my = e.clientY - r.top - r.height / 2;
        btn.style.transform = `translate3d(${mx * 0.28}px, ${my * 0.36}px, 0) scale(1.03)`;
      });
      btn.addEventListener('pointerleave', () => { btn.style.transform = ''; });
    }

    btn.addEventListener('click', (e) => {
      const r = btn.getBoundingClientRect();
      const size = Math.max(r.width, r.height);
      const ripple = document.createElement('span');
      ripple.className = 'ripple';
      ripple.style.width = ripple.style.height = `${size}px`;
      ripple.style.left = `${e.clientX - r.left - size / 2}px`;
      ripple.style.top = `${e.clientY - r.top - size / 2}px`;
      btn.appendChild(ripple);
      setTimeout(() => ripple.remove(), 620);
    });
  });

  /* ---------- 6. 3D TILT ON ART STACKS ---------- */
  if (fine && !reduced) {
    document.querySelectorAll('[data-tilt]').forEach((el) => {
      const card = el.closest('.card') || el;
      card.addEventListener('pointermove', (e) => {
        const r = card.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width - 0.5;
        const py = (e.clientY - r.top) / r.height - 0.5;
        el.style.transform =
          `perspective(900px) rotateY(${px * 10}deg) rotateX(${-py * 8}deg) translateZ(18px)`;
      });
      card.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
  }

  /* ---------- 7. NAV ---------- */
  const nav = document.getElementById('nav');
  const onScroll = () => nav.classList.toggle('is-stuck', window.scrollY > 24);
  addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  const burger = document.getElementById('burger');
  const links = document.querySelector('.nav__links');
  burger?.addEventListener('click', () => {
    const open = links.classList.toggle('is-open');
    burger.setAttribute('aria-expanded', String(open));
  });
  links?.querySelectorAll('a').forEach((a) => {
    a.addEventListener('click', () => {
      links.classList.remove('is-open');
      burger?.setAttribute('aria-expanded', 'false');
    });
  });

  /* active link on scroll */
  const sections = [...document.querySelectorAll('section[id]')];
  const navLinks = [...document.querySelectorAll('.nav__links a')];
  if (sections.length && 'IntersectionObserver' in window) {
    const spy = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const id = entry.target.id;
        navLinks.forEach((a) =>
          a.classList.toggle('is-active', a.getAttribute('href') === `#${id}`)
        );
      });
    }, { threshold: 0.4 });
    sections.forEach((s) => spy.observe(s));
  }

  /* ---------- 8. NEWSLETTER ---------- */
  const form = document.getElementById('subscribe');
  const msg = document.getElementById('submsg');
  form?.addEventListener('submit', (e) => {
    e.preventDefault();
    const email = document.getElementById('email');
    const ok = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim());

    msg.classList.toggle('is-error', !ok);
    msg.textContent = ok
      ? 'Welcome to the family. Check your inbox, shinobi.'
      : 'Please enter a valid email address.';

    if (ok) { form.reset(); }
  });
})();
