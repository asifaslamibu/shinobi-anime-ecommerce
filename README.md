# SHINOBI — Anime & Manga Ecommerce

A full ecommerce store in **core PHP** (no framework) + **MySQL/MariaDB**, built on a
cinematic dark anime design system. 318 real products imported from a WooCommerce
CSV export.

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4)
![MariaDB](https://img.shields.io/badge/MariaDB-10.4-003545)
![No framework](https://img.shields.io/badge/framework-none-F47A20)

---

## Features

**Storefront**
- Product catalogue — 318 products, 71 categories, 2,389 images
- Category filtering (nested — `Manga` also returns `Manga > Shonen > ...`)
- Search, 4 sort orders, pagination
- Product detail with image gallery and related products

**Shop**
- Session cart (works for guests — no signup wall)
- Checkout with cash-on-delivery
- Order confirmation + order history
- Free shipping over $50

**Accounts**
- Register / login / logout
- Customer order history
- Admin dashboard: revenue, orders, inline status changes

---

## Setup

```bash
# 1. Point a web server at this folder (XAMPP: drop it in htdocs/)

# 2. Create the database + import all 318 products from the CSV
php app/import.php

# 3. Pull the product images local (optional — they're already committed)
php app/download-images.php

# 4. Create an admin
php app/make-admin.php admin@example.com "YourStrongPassword" "Admin"
```

Then open <http://localhost/astro-dark/>.

Database credentials live in **`app/config.php`** (XAMPP defaults: `root`, no password).

Alternatively, load `database/astro_dark.sql` directly — it contains the full
catalogue. Account tables are structure-only: **no password hashes, customer
emails or order addresses are ever committed.**

---

## Structure

```
app/
  config.php          database credentials, CSV path, page size
  db.php              PDO + query helpers (prepared statements only)
  auth.php            sessions, password hashing, CSRF
  cart.php            session cart + order placement
  catalog.php         every catalogue read the site does
  import.php          WooCommerce CSV -> MySQL (idempotent, upserts on SKU)
  download-images.php pull remote images local, repoint the DB
  make-admin.php      CLI only
  partials/           shared header, footer, product card

index.php   shop.php   product.php
cart.php    checkout.php   order.php
login.php   register.php   account.php
admin/index.php
```

---

## Security

- Passwords hashed with `password_hash()` — never plaintext, never MD5
- Every state-changing POST requires a **CSRF token**
- All SQL uses **prepared statements**; sort keys are whitelisted
- Login failure never reveals whether the email exists
- **The cart stores only product IDs and quantities — never prices.** Prices are
  always re-read from the database, so a tampered form can't buy a $2,000 statue
  for a penny
- Order items snapshot name + price at purchase time, so a later price change
  can't rewrite what a customer paid
- An order is only visible to its owner, an admin, or the guest who just placed it

---

## Not done yet

- **Card payment is a stub** — it marks the order paid but no gateway is
  connected. Do not take real money with it.
- Stock is not decremented on purchase.
