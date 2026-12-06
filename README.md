# VELTREX ESPORTS

**Premium esports organization website + management platform.**
A complete, production-ready organization site, recruitment system, secure admin dashboard, and independent merchandise store — built with **pure HTML5, CSS3, Vanilla JavaScript, PHP 8+ and MySQL**. No frameworks, no Node.js. Ready for standard **cPanel PHP/MySQL hosting**.

> **ONE TEAM. ONE VISION. ONE GOAL.**
> THE NEXT GENERATION STARTS HERE. · YOUR TALENT. YOUR AMBITION. OUR LEGACY. · JOIN THE FAMILY. COMPETE FOR GLORY.

---

## 1. Overview

| Area | What you get |
|------|--------------|
| **Public site** | Home, About, Teams, Players, Content Creators, Staff, Achievements, Tournaments, News, Partners & Sponsors, Gallery, Store, Recruitment, Contact, Privacy, Terms, custom 404 |
| **Teams** | Team directory + individual team pages, roster, manager, coach, socials, competitive status |
| **Creators** | Creator hub + individual profiles + **creator application** with file uploads, unique reference, admin & applicant email |
| **Staff recruitment** | 14 positions + **staff application** (CV PDF + portfolio uploads), full application lifecycle |
| **Admin** | Secure login, CSRF, role-based permissions, **20 modules**, CRUD + search/filters/sorting/pagination/confirmations, email logs, settings, audit |
| **Store** | Categories, products, images (front/back), sizes, colors, inventory, cart, checkout, **Cash on Delivery / Bank Transfer** (no fake gateways), order tracking, order history, customer management, sales |
| **Email** | **PHPMailer** SMTP, branded HTML templates, all required events, **email logs**, failure never loses data |
| **Security** | PDO prepared statements, `password_hash`, CSRF, rate limiting, secure sessions, upload hardening, XSS escaping, RBAC, private CV access, `.htaccess` |
| **SEO/Perf** | Semantic HTML, meta, Open Graph, Twitter cards, JSON-LD, sitemap.xml, robots.txt, lazy images, **minified CSS/JS**, responsive |
| **i18n** | `lang/` structure ready for **English + French + Arabic (RTL)** |

---

## 2. Requirements

- **PHP 8.1+** (8.2 recommended) with extensions: `pdo`, `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `json`, `session`, `gd`, `fileinfo`, `sodium`, `zip`
- **MySQL 8.0+** (or MariaDB 10.6+) with `InnoDB`
- **Apache** with `mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires` (cPanel standard). Works on `mod_php` and `php-fpm`.
- **PHPMailer** (`phpmailer/phpmailer`, bundled in `vendor/`; or run `composer install`)
- SMTP credentials for email (any provider; for tests, `MAIL_ENABLED=false` logs instead of sending)

---

## 3. Project structure

```
veltrex/
├── index.php  about.php  teams.php  team.php  players.php  player.php
├── creators.php  creator.php  staff.php  achievements.php  tournaments.php
├── news.php  news-article.php  partners.php  gallery.php  contact.php
├── recruitment.php  privacy.php  terms.php  404.php
├── creator-application-success.php  staff-application-success.php
├── store/            index.php product.php cart.php checkout.php success.php track.php history.php
├── admin/            index.php login.php dashboard.php logout.php reset-password.php
│   ├── teams.php players.php creators.php staff.php applications.php staff-applications.php
│   ├── recruitment.php news.php tournaments.php achievements.php partners.php gallery.php
│   ├── products.php categories.php orders.php customers.php contact.php
│   ├── email-logs.php users.php settings.php download.php
│   └── includes/     header.php footer.php
├── actions/          creator-application.php staff-application.php contact.php order.php update-application.php
├── includes/         config.php database.php auth.php functions.php csrf.php session.php
│   ├── mailer.php notifications.php uploads.php admin-crud.php cart.php helpers.php
│   ├── header.php footer.php
│   ├── creator-application-form.php staff-application-form.php
│   └── email-templates/ layout.php
├── assets/           css/{style,responsive,animations,admin,store}.css + .min.css
│   └── js/{main,animations,store,admin}.js + .min.js  images/ icons/
├── uploads/          products players creators applications gallery news teams partners staff (hardened)
├── storage/          sessions/ logs/
├── public/logo.png   (original VeltRex logo, preserved)
├── database/         schema.sql seed.sql create-admin.php
├── lang/             en.php fr.php ar.php
├── tools/            minify.php generate-sitemap.php test.php
├── vendor/           phpmailer/phpmailer
├── .htaccess .env.example composer.json robots.txt sitemap.xml
```

The original logo is preserved at **`public/logo.png`** and copied to `assets/images/logo.png` + resized variants `logo-512/256/128/64.png`. No brand assets are removed.

---

## 4. Local installation

```bash
# 1. Get the code
cd veltrex

# 2. PHP dependencies (PHPMailer). Vendor is bundled, but you can regenerate:
composer install

# 3. Create database + user (MySQL CLI):
mysql -u root -p <<SQL
CREATE DATABASE veltrex_esports CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'veltrex'@'localhost' IDENTIFIED BY 'CHANGE_ME_STRONG';
GRANT ALL PRIVILEGES ON veltrex_esports.* TO 'veltrex'@'localhost';
FLUSH PRIVILEGES;
SQL

# 4. Import schema + seed:
mysql -u veltrex -p veltrex_esports < database/schema.sql
mysql -u veltrex -p veltrex_esports < database/seed.sql

# 5. Configure (choose ONE):
cp .env.example .env                       # edit .env, OR
cp includes/config.local.php.example includes/config.local.php   # edit secrets

# 6. Create your admin account:
php database/create-admin.php
#   or non-interactive:
php database/create-admin.php --name="You" --email=you@example.com --role=super_admin --password="StrongPass123"

# 7. Make uploads + storage writable:
chmod -R 775 uploads storage

# 8. Serve. Built-in server for local dev:
php -S 127.0.0.1:8000 router.php
#   then open http://127.0.0.1:8000  and  http://127.0.0.1:8000/admin
```

### Configuration precedence
Environment variables → `.env` file → `includes/config.local.php` → safe defaults. Real secrets are **never** stored in public files; `.env` and `config.local.php` are blocked from web access.

---

## 5. Database

- **`database/schema.sql`** — complete MySQL schema (all required tables + support tables), InnoDB, `utf8mb4`, PKs, FKs, indexes, `created_at`/`updated_at`. Idempotent `CREATE TABLE IF NOT EXISTS`.
- **`database/seed.sql`** — admin roles + permissions, the **7 VeltRex teams**, **14 staff positions**, **7 store categories**, site settings, clearly-marked **DEMO** products. **No invented players, creators, staff, achievements, sponsors or statistics.**
- **Required tables:** `admins`, `admin_roles`, `admin_permissions`, `teams`, `players`, `creators`, `creator_applications`, `staff`, `staff_positions`, `staff_applications`, `application_notes`, `news`, `tournaments`, `achievements`, `partners`, `gallery`, `categories`, `products`, `product_images`, `product_sizes`, `product_colors`, `inventory`, `customers`, `orders`, `order_items`, `contact_messages`, `email_logs`, `site_settings` (+ `admin_login_attempts`, `password_reset_tokens`, `admin_audit_log`, `rate_limits`).
- Statistics on the homepage are **computed from DB** with **admin overrides** in Website Settings; nothing is invented.

---

## 6. Admin dashboard

**URL:** `/admin` (→ `/admin/login.php`).

### Authentication & security
- `password_hash()` / `password_verify()`, rehash-on-login, password-strength policy
- **CSRF** on every state change (`_csrf`, `hash_equals`), **session regeneration** on login/logout, secure `HttpOnly`/`SameSite`/`Secure` cookies, strict session mode
- **Login attempt throttling** + temporary lockout (`admin_login_attempts`), per-IP + per-account rate limiting
- **Secure password reset** — single-use, hashed, expiring token, emailed link; generic response (no account enumeration)
- **Role-based permissions** (`admin_roles` + `admin_permissions`, `module.action`, `*` wildcard), `admin_require()`, self-escalation protections
- **Audit log** (`admin_audit_log`), private **CV/portfolio downloads** via authenticated `admin/download.php` (no direct web access, path-traversal blocked)

### Modules (all CRUD + search/filters/sorting/pagination/confirmations)
1 Dashboard · 2 Teams · 3 Players · 4 Creators · 5 Staff · 6 Creator Applications · 7 Staff Applications · 8 Recruitment (positions) · 9 News · 10 Tournaments · 11 Achievements · 12 Partners · 13 Gallery · 14 Store (Products) · 15 Product Categories · 16 Orders · 17 Customers · 18 Email Management (logs) · 19 Admin Users (+roles/permissions) · 20 Website Settings · + Contact messages.

### Applications
Statuses (creator): **New Application, Under Review, Shortlisted, Accepted, Rejected, More Info, Archived**. (staff): **New Application, Under Review, Shortlisted, Interview, Accepted, Rejected, Archived**.
Admin can read full application, **download CV**, view portfolio, **change status**, **add internal notes**, **assign responsible staff**, **send acceptance / rejection / interview invitation / shortlisted / request-more-info emails**, **archive**.

### Orders
Statuses **Pending, Confirmed, Processing, Shipped, Delivered, Cancelled**; change status (notifies customer), tracking number, admin notes, delete; sales stats on dashboard.

---

## 7. Store

- **Categories** (Jerseys, T-Shirts, Hoodies, Pants, Caps, Accessories, Gaming Merchandise).
- **Products:** name, description, images (**front/back/gallery**, re-encoded server-side), price, discount, sizes, colors, stock, category, status, featured.
- **Cart** (server session + validation), update quantities, remove, clear.
- **Checkout:** full name, email, phone, city, address, postal code, notes; totals; **Payment method: Cash on Delivery or Bank Transfer** (no fake gateways); bank-transfer instructions.
- **Order confirmation**, **order number**, **order tracking** (`store/track.php`), **order history** (`store/history.php`), **stock decrement** (+inventory ledger), **customer upsert**.
- **Emails** to customer + administration on order; status/shipping/delivery emails on admin updates.

---

## 8. Email (PHPMailer + SMTP)

`includes/mailer.php` + `includes/notifications.php` + branded `includes/email-templates/layout.php`.

**SMTP via environment/secure config only** — never hardcoded. Set `SMTP_HOST/PORT/USERNAME/PASSWORD/ENCRYPTION`, `MAIL_FROM_*`, `MAIL_ADMIN_ADDRESS`. `MAIL_ENABLED=false` logs without sending (useful for tests). Transports: `smtp`, `sendmail`, `phpmail`. TLS peer verification on by default.

**Events:** creator (new→admin, confirmation, accepted, rejected, more-info) · staff (new→admin, confirmation, shortlisted, interview, accepted, rejected) · store (new→admin, confirmation, status, shipping, delivery) · contact (new→admin, confirmation) · admin password reset.

**Every send is logged** in `email_logs` (`queued`→`sent`/`failed`, error text). **If delivery fails, data is still saved.** See admin **Email Logs**. Note: actual delivery requires valid external SMTP credentials.

---

## 9. Security checklist

PDO prepared statements (no emulation) · input validation server-side · output escaping (`e()`) · XSS protection + CSP · `password_hash`/`password_verify` · CSRF · secure session cookies + regeneration · login throttling · form rate limiting · upload MIME validation (`finfo`, not client MIME) + extension allowlist/blocklist + size limits + **random filenames** + **GD re-encoding** + **PHP execution disabled in uploads** + private document access · RBAC · protected `/admin` · no path traversal · `.htaccess` blocks sensitive files + PHP in uploads · secure config (`.env`/`config.local.php`, blocked, never web-served) · `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` · optional HSTS + HTTPS redirect (enable in `.htaccess` once TLS confirmed).

---

## 10. SEO & performance

Semantic HTML, `lang`, `dir` (RTL for Arabic), `<title>`, meta descriptions, **Open Graph**, **Twitter cards**, **JSON-LD** (Organization/WebSite/SportsTeam/Person/Product/NewsArticle), canonical URLs, **SEO-friendly URLs** + slugs + `.htaccess` rewrites, **sitemap.xml** (`php tools/generate-sitemap.php`), **robots.txt**, lazy images, responsive `<picture>`-ready, **minified CSS/JS** (`php tools/minify.php` → `*.min.*`), deferred scripts, font `preconnect`, `prefers-reduced-motion`, accessibility (skip link, ARIA, labels, focus-visible), **custom 404**.

Regenerate minified assets after editing sources: `php tools/minify.php`. Regenerate sitemap: `php tools/generate-sitemap.php`.

---

## 11. cPanel deployment

1. **Upload** the whole project to `public_html/` (or a subdomain docroot). Keep `public/logo.png`, `assets`, `uploads`, `storage`, `includes`, `vendor`, `.htaccess`.
2. **PHP version:** cPanel → *Select PHP Version* → **8.1+**; enable `pdo_mysql`, `mysqli`, `mbstring`, `openssl`, `gd`, `fileinfo`, `sodium`, `json`, `session`, `zip`.
3. **Database:** cPanel → *MySQL Databases* → create DB + user, add user to DB with **All Privileges**. Note DB name/user/pass (cPanel prefixes).
4. **Import:** cPanel → *phpMyAdmin* → select DB → *Import* `database/schema.sql`, then `database/seed.sql`. (Or use the *MySQL* CLI if SSH.)
5. **Configure secrets:** create `.env` in project root **or** `includes/config.local.php` (copy the `.example`). Set `APP_URL=https://your-domain`, `APP_ENV=production`, `APP_DEBUG=false`, DB credentials, SMTP. **Never** put secrets in publicly served `.css/.js/.php`; `.htaccess` blocks `.env`/`config.local.php`. Ideally place config **above** the webroot and point to it.
6. **Admin:** `php database/create-admin.php` (SSH) **or** insert a hashed admin (`password_hash`) via phpMyAdmin. Log in at `/admin`. **Change the demo password immediately**; no admin is seeded.
7. **Permissions:** `chmod -R 755` project; `chmod -R 775 uploads storage`. Ensure upload `.htaccess` files are preserved.
8. **Apache:** `.htaccess` included. Ensure `mod_rewrite` + `mod_headers` enabled. `ErrorDocument 404 /404.php`.
9. **Sitemap/robots:** `php tools/generate-sitemap.php`; submit `https://your-domain/sitemap.xml` to search engines. Update `APP_URL`.
10. **Vendor:** PHPMailer is bundled in `vendor/`; if uploading excluding vendor, run `composer install` on a matching PHP 8.1+ environment or via SSH.

### SSL setup
- Install a TLS certificate (cPanel *SSL/TLS* / *AutoSSL* / Let's Encrypt).
- Set `APP_URL=https://your-domain`, session cookies become `Secure` automatically over HTTPS.
- Uncomment the HTTPS redirect + `Strict-Transport-Security` lines in `.htaccess` once HTTPS works for all pages/assets.
- Ensure `http://` redirects to `https://`; no mixed-content (all asset URLs are root-relative/absolute HTTPS).

### Backup & maintenance
- **Database:** schedule `mysqldump` (cPanel *Backup* / cron): `mysqldump -u USER -p DB > backup-$(date +%F).sql`. Keep off-site copies.
- **Files:** back up `uploads/`, `storage/`, and **your config secrets** (not in repo).
- **Restore:** recreate DB, import dump, restore `uploads`, keep config, clear `storage/sessions`.
- **Maintenance:** `APP_DEBUG=false` in production; review **Email Logs** + `storage/logs`; prune `rate_limits`/`admin_login_attempts`/`email_logs` periodically; rotate SMTP/DB passwords; keep PHP + PHPMailer updated; regenerate minified assets + sitemap after edits; run `php tools/test.php` after deploy.

---

## 12. Testing

```bash
php tools/test.php          # syntax + required files + DB + schema + security checks
php tools/minify.php        # rebuild *.min.css / *.min.js
php tools/generate-sitemap.php
php database/create-admin.php
```

`php tools/test.php` verifies PHP syntax of every file, presence of required routes/assets, **database connectivity**, **all required tables**, and security primitives. Local dev uses `php -S 127.0.0.1:8000 router.php` (router emulates `.htaccess`); production uses Apache `.htaccess`.

---

## 13. Internationalization

English is primary. `lang/en.php`, `lang/fr.php`, `lang/ar.php`; `?lang=fr|ar|en`; `__()`; `<html dir="rtl">` for Arabic. UI chrome is translated; **database content is whatever admins enter**. Structure is ready to expand.

---

## 14. What requires external credentials

- **Email delivery** requires real **SMTP host/port/user/pass** (and verified sender domain). Without it, emails are logged as `failed` in `email_logs`; **no data is lost**. `MAIL_ENABLED=false` disables sending (still logs).
- **MySQL** requires a running server + credentials; the app needs the schema imported.
- **Production HTTPS/HSTS** needs a TLS certificate on the host.
- **cPanel** specifics (PHP version selection, DB naming prefix, Apache modules) are host-controlled.

No payment gateways are implemented (by requirement): **Cash on Delivery + Bank Transfer** only. No invented players/creators/staff/achievements/sponsors/statistics. Sample merchandise is clearly marked **[DEMO]** and editable.

---

## 15. Brand

Background `#08080D` · Secondary `#11111B` · Primary purple `#8B35FF` · Neon purple `#B45CFF` · Electric blue `#287BFF` · White `#FFFFFF` · Muted `#A3A3B5`. Original **VeltRex logo** preserved. Instagram: https://www.instagram.com/veltrex_esports/ · Discord: https://discord.gg/hcPXGVucka.
