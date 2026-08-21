# Vows — Online Wedding Invitation (CI4)

CodeIgniter 4 app for digital wedding invitations: **marketing site**, **public invites**, **couple dashboard**, and **owner HQ** (templates, orders, users).

## Stack

- CodeIgniter 4.7
- PHP 8.2+
- MySQL 8.x on your **local machine** (port **3306**)
- Redis (local, port **6379**) for public invite/catalog caches, rate limits, and login lockouts

Docker is **not** required.

## 1. Prerequisites

- PHP 8.2+ (`mysqli`, `intl`, `mbstring`, `json`, `curl`)
- Composer
- Local MySQL running
- Local Redis running (`brew services start redis` on macOS)

## 2. Local database setup

This app uses database name **`wedding_invite`**

```bash
# Create DB (once)
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS wedding_invite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# If trigger migration fails:
mysql -u root -p -e "SET GLOBAL log_bin_trust_function_creators = 1;"
```

`.env` (local):

```ini
database.default.hostname = 127.0.0.1
database.default.database = wedding_invite
database.default.username = root
database.default.password = YOUR_LOCAL_PASSWORD
database.default.DBDriver = MySQLi
database.default.port = 3306

app.baseURL = 'http://localhost:8080/'

cache.handler = predis
cache.backupHandler = file
cache.redis.host = 127.0.0.1
cache.redis.port = 6379
```

## 3. Install, migrate, seed

```bash
composer install
php spark migrate
php spark db:seed WeddingSeeder
```

Fresh reset (drops all tables in `wedding_invite`, then migrates + seeds):

```bash
php spark migrate:refresh --all
php spark db:seed WeddingSeeder
```

This seeds:

- Couple demo, owner demo, sample invite content
- Marketing catalog templates + prices
- CSS/JS files under `public/template/{slug}/`
- Demo photos under `public/image/demo/` (marketing + template previews; no remote Unsplash URLs)

Couple / owner dashboards upload images as files (JPG/PNG/WebP) with live preview — not URL fields.

## 4. Run

```bash
./scripts/serve.sh
# http://127.0.0.1:8080
```

---

## How to use

### Marketing & guest invite

| What | URL |
|------|-----|
| Home | http://localhost:8080/ |
| Templates catalog | http://localhost:8080/templates |
| Demo invite (Garden) | http://localhost:8080/i/tpl-garden-romance |
| Other demos | `/i/tpl-classic-ivory`, `/i/tpl-modern-dusk`, `/i/tpl-sakura-soft`, `/i/tpl-midnight-luxe` |

### Couple dashboard

| | |
|--|--|
| Login | http://localhost:8080/admin/login |
| Account | `admin@wedding.test` / `admin123` |
| Edit invite | `/edit` |
| Preview | `/admin/preview` |
| RSVP / gifts | `/admin/rsvps`, `/admin/gifts` |

### Owner HQ

| | |
|--|--|
| Login | http://localhost:8080/owner/login |
| Account | `owner@vows.test` / `owner123` |
| Templates | `/owner/templates` — add / edit / delete (upload CSS & JS per template) |
| Users / orders / activity | `/owner/users`, `/owner/orders`, `/owner/activity` |

**Template assets:** files live in `public/template/{slug}/style.css` and `script.js`. DB columns `css_path` / `js_path` store those paths only.

---

## Useful commands

```bash
php spark migrate
php spark migrate:refresh --all    # wipe schema in current DB, re-run migrations
php spark db:seed WeddingSeeder
php spark db:seed MarketingSeeder  # catalog + public/template assets only
./scripts/serve.sh
```

## Out of scope

Production WhatsApp blast, multi-tenant SaaS hardening, CDN uploads beyond local `public/`.
