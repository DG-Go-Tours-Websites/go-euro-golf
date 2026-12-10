# Deployment: Hostinger shared / Business web hosting (hPanel)

> Hostinger options vary by plan, so check the generic steps below against your hPanel. goeurogolf.com itself still serves the existing WordPress site; this Laravel site runs on a temporary Hostinger domain until the owner decides where it goes.

## Go Euro Golf on Hostinger (live since 2026-12-03)
Server: shared Hostinger account (SSH port 65002, many other sites in `~/domains`: touch only this one), temporary domain **`superb-palegoldenrod-trout-80.hostingersite.com`**, app in `~/domains/<domain>/app`, `public_html` symlinked to `app/public` (the Hostinger default folder is kept as `public_html.hostinger-default-<date>`). Server, user and database names (no passwords) are in the git-ignored `.deploy.env`. MySQL from the server is `127.0.0.1`.
- **The code is uploaded over SSH** (a tarball of `git ls-files -co --exclude-standard` + `public/build`), not cloned: the GitHub repository is private and the server has no access to it. Files deleted locally are **not** deleted on the server (remove them by hand if they matter).
- **First install, once (done 2026-12-03):** `GEG_SSH_PASSWORD=... GEG_DB_PASSWORD=... GEG_ADMIN_EMAIL=... bash scripts/first-deploy.sh` (uploads the code, writes the production `.env` on the server only, composer install, key, migrate, seed, storage link, public_html symlink, caches, starts the photo import; prints a generated admin login once). Production starts with `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log` and Google test reCAPTCHA keys: set real ones before ads.
- **Every change after that:** `GEG_SSH_PASSWORD=... bash scripts/deploy.sh` (builds, uploads, composer install, migrate, `images:import-seed`, caches, restarts PHP workers, starts `source:import` in the background). It does not commit or push: do that yourself.
- **Content copied from goeurogolf.com:** the seeders create all text; `source:import` (log: `storage/logs/source-import.log`) then downloads ~1,000 photos from goeurogolf.com and fills in rows that have none (admin edits survive, a lock stops overlapping runs). The first run takes a while; the pages fill in as it goes.
- When the real domain is ready, change `APP_URL` in the server `.env` (then `php artisan optimize`) and `GEG_URL` in `.deploy.env`.
- Never put `lsphp` literally into a remote command: `pkill -f '[l]sphp'` would match the deploy's own shell and kill it (that is why the AddHandler line is written `ls''php` in the scripts).

## Before you start

- Plan needs **PHP 8.2+** (hPanel > Advanced > PHP Configuration; enable extensions `curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip`), **MySQL**, **SSH** (Business plans and up; otherwise use File Manager + a pre-built `vendor`), and **Cron Jobs**.
- Build assets **locally** (hosting often has no Node): `npm install && npm run build`. Upload `public/build`.
- Never upload `.env` from your PC. Create the production one on the server.

## 1. Create the database
hPanel > Databases > MySQL Databases: create database + user, note the names (they are prefixed, e.g. `u123_ggt`).

## 2. Upload the code
Put the whole project **outside the public web root**, e.g. `/home/uXXXX/domains/goeurogolf.com/app/`, so `.env` and `vendor` are never web-accessible.
Point the domain at the project's `public` folder using one of:
- **Best**: hPanel > Websites > (domain) > Advanced > *Change document root* to `.../app/public` (if your plan offers it).
- Otherwise: replace `public_html` with a symlink to `app/public` over SSH (`rm -r public_html && ln -s app/public public_html`).
- Last resort: copy the contents of `public/` into `public_html/` and edit the two paths in `public_html/index.php` to point at `../app/vendor/autoload.php` and `../app/bootstrap/app.php`; also point `storage:link` at `public_html/storage`.

Upload with Git (SSH `git clone`), SFTP, or a zip. Exclude `node_modules`, `.env`, `storage/logs/*`.

## 3. Production `.env` (create on the server)
```
APP_NAME="Go Euro Golf"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://goeurogolf.com
APP_KEY=                      # php artisan key:generate --force
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=u123_ggt
DB_USERNAME=u123_ggt
DB_PASSWORD=...
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database     # real queue (see step 6)
MAIL_MAILER=smtp              # Hostinger mailbox SMTP details
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@goeurogolf.com
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=noreply@goeurogolf.com
RECAPTCHA_SITE_KEY=           # REAL keys from google.com/recaptcha (v2 checkbox). Remove the test keys!
RECAPTCHA_SECRET_KEY=
GHL_API_TOKEN=                # leave blank until ready
GHL_LOCATION_ID=
ADMIN_SEED_EMAIL=you@yourdomain.com
ADMIN_SEED_PASSWORD=a-long-unique-password
```
Register the real domain (and `localhost` is not needed) in the reCAPTCHA admin console.

## 4. Install and migrate (SSH, inside the app folder)
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force          # first install only: creates pages, packages, quiz, admin
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```
Then change the admin password at Admin > Admin users, and remove `ADMIN_SEED_PASSWORD` from `.env`. After every deploy: `php artisan migrate --force` then re-run the three `:cache` commands.

## 5. Settings in the admin
Admin > Site settings: legal company name, phone, email, address, notification emails, GTM ID, logo. Replace SAMPLE packages and placeholders (CONTENT_TO_CONFIRM.md).

## 6. Queue worker and scheduler (shared hosting = cron)
Shared hosting cannot keep a worker running, so use cron (hPanel > Advanced > Cron Jobs), **every minute**:
```
* * * * * cd /home/uXXXX/domains/goeurogolf.com/app && /usr/bin/php artisan queue:work --stop-when-empty --max-time=50 --tries=3 >> /dev/null 2>&1
* * * * * cd /home/uXXXX/domains/goeurogolf.com/app && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```
Use the PHP binary path hPanel shows for your PHP version. Enquiry emails and GHL syncs run within about a minute of the submission. The scheduler line is **required**: `trash:purge` runs daily (03:20) and permanently deletes admin content that has been in the Trash for 60 days. Without it nothing is purged; `php artisan trash:purge` does it by hand. (On a VPS use Supervisor: `php artisan queue:work --sleep=3 --tries=3`.) If the queue is not running, enquiries are still saved; only email/CRM are delayed.

## 7. After going live
- HTTPS on (hPanel > SSL, force HTTPS). `.htaccess` already adds compression and 1-year caching for `/build` assets.
- Submit `https://goeurogolf.com/sitemap.xml` in Google Search Console.
- Run the checks in SEO_CHECKLIST.md and test one real enquiry end to end (email + admin + GHL).
- Backups: hPanel backups plus a regular MySQL dump.
- GHL: add the token/location to `.env`, `php artisan config:cache`, `php artisan ghl:setup`, `php artisan ghl:test`.

## Hostinger notes (learned on the sister sites; apply here too)
- DB host on the server is `127.0.0.1` (the `srv*.hstgr.io` host rejects non-whitelisted IPs). `.env` exists only on the server.
- `deploy.sh` restarts the LiteSpeed PHP workers (`pkill -f '[l]sphp'`) after caching: otherwise they keep serving stale OPcache code and every route except `/` can 404 (happened 2026-11-30). The `[l]` matters: a plain `pkill -f lsphp` also matched the deploy's own remote shell and killed it before the background `source:import` started (2026-11-30 to 2026-12-02 no import ran on deploy; FAQs, team, testimonials and posts were then imported by hand). The import is started with `setsid nohup` so it survives the SSH session.
- The server CLI default is PHP 8.2 but the lockfile needs 8.4: use `/opt/alt/php84/usr/bin/php`. The web PHP version is forced by `AddHandler application/x-httpd-alt-php84___lsphp .php` at the top of `public/.htaccess` on the server (marked `skip-worktree`; not committed).
- No Node on the server: run `npm run build` locally and upload `public/build` (gitignored).
- Packages use soft deletes (Trash tab + bulk actions in admin, `PackageController::bulk`). Optional `rating` (0-5, REAL only; sample packages show a "sample rating" label) + `review_count`; `price_from` (current price) and optional `price_was` (the crossed-out "From $X pp" price above it, only when higher; admin labels: "From price" = price_was, "Current price" = price_from).
- Blog posts: featured `image` (cards, home, top of post); `BlogImagesSeeder` fills empty images + a 3rd sample post (safe to re-run).
- Testimonials have `name`, `location`, `source` (shown on the card) and optional `destination_id` / `tour_type_id` / `travel_style_id` (which page they are about; none = general); the three seeded ones are dummy, general and badged PLACEHOLDER.
- Update: `GEG_SSH_PASSWORD=... bash scripts/deploy.sh "message"` (builds, commits, pushes, uploads build, pulls, migrates; server details in git-ignored `.deploy.env`).
