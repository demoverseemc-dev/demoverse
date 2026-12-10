# DEMOVERSE — Deployment Guide (Hostinger VPS)

Target setup: one **Hostinger VPS** (Ubuntu 24.04 LTS) running Nginx, PHP 8.4 (FPM), PostgreSQL and a queue worker.

| Concern | Choice |
|---|---|
| App | Laravel 13 (this repository) |
| Database | PostgreSQL on the VPS itself |
| Public artwork | VPS NVMe disk, `storage/app/public` |
| Chat attachments | VPS disk, `storage/app/private` |
| Email | Resend over SMTP |
| HTTPS | Let's Encrypt (Certbot) |
| Backups | Independent and off-server (restic) |

Cloudflare R2 and Supabase are **not** used for the first deployment (see the appendix for later).

Nothing here has been purchased or deployed. Every command is run by a person, on purpose.

> **Golden rules:**
> - Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe`. Production blocks them.
> - Never commit `.env`.
> - Back up before every migration.
> - Never delete or replace `storage/` during a deploy: it holds every uploaded file.

Local development is unchanged: SQLite (`DB_CONNECTION=sqlite`), the `log` mailer, and the same two local disks.

---

## 1. PHP version and extensions

**PHP 8.4.1 or newer** is required. `composer.json` says `^8.3`, but the locked packages (Symfony 8) need ≥ 8.4.1.
Ubuntu 24.04 ships PHP 8.3, so install 8.4 from the `ondrej/php` PPA:

```bash
sudo add-apt-repository ppa:ondrej/php && sudo apt update
sudo apt install php8.4-fpm php8.4-cli php8.4-common php8.4-pgsql php8.4-sqlite3 \
                 php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl
php -v && php -m
```

| Extension | Needed for |
|---|---|
| `pdo_pgsql` (php8.4-pgsql) | Production database |
| `pdo_sqlite` (php8.4-sqlite3) | The one-time copy of the local SQLite data (§11) |
| `mbstring`, `xml`/`dom`/`simplexml`, `curl`, `fileinfo`, `openssl`, `ctype`, `tokenizer`, `filter`, `hash`, `session`, `pcre` | Laravel, Fortify, uploads, PayMongo |
| `zip` | Composer |
| `opcache` | Performance (enabled by default with FPM) |

GD and Imagick are **not** required: images are resized in the browser before upload.
`proc_open` must stay enabled; the scheduler and FFmpeg use it.

PHP settings in `/etc/php/8.4/fpm/php.ini`:

```ini
upload_max_filesize = 12M   ; images are ≤ 8 MB; videos arrive in 5 MB chunks
post_max_size = 16M
memory_limit = 256M
max_execution_time = 60
expose_php = Off
```

Then run `sudo systemctl restart php8.4-fpm`.

## 2. Composer and Node build requirements

- **Composer 2.x** (from getcomposer.org). Production install:
  ```bash
  composer install --no-dev --optimize-autoloader --no-interaction
  ```
  `--no-dev` is mandatory: it leaves out development tools (Laravel Boost and its `/_boost/browser-logs` route, Pail, Faker).
- **Node.js 20.19+ or 22.12+** (Vite 8), only to build assets: `npm ci && npm run build` produces `public/build/`.
  Build either on the VPS (install Node 22) or on your PC, then upload `public/build/`.
- Never upload `public/hot`: it makes pages load assets from a Vite dev server.

## 3. Production environment variables

Create `/var/www/demoverse/.env` from `.env.example`. Then `chmod 640 .env` and `chown deploy:www-data .env`.

```dotenv
APP_NAME=DEMOVERSE
APP_ENV=production
APP_KEY=                       # use the SAME key as local when moving existing data (it decrypts 2FA secrets)
APP_DEBUG=false
APP_URL=https://your-domain.example

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=demoverse
DB_USERNAME=demoverse
DB_PASSWORD=<long random password>
DB_SSLMODE=prefer              # local connection; SSL is only required for a database on another machine

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true     # already the default when APP_URL is https
CACHE_STORE=database
QUEUE_CONNECTION=database
QUEUE_WORK_VIA_SCHEDULER=false # Supervisor runs the worker (§10)

DEMOVERSE_UPLOADS_DISK=public  # storage/app/public, served at https://your-domain/storage/...
DEMOVERSE_PRIVATE_DISK=local   # storage/app/private, never web-accessible

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.resend.com
MAIL_PORT=465
MAIL_USERNAME=resend
MAIL_PASSWORD=re_...           # Resend API key
MAIL_FROM_ADDRESS="no-reply@your-domain.example"
MAIL_FROM_NAME="${APP_NAME}"
DEMOVERSE_CONTACT_EMAIL=       # where contact-form messages are forwarded

FFMPEG_BINARY=/usr/bin/ffmpeg
FFPROBE_BINARY=/usr/bin/ffprobe

PAYMONGO_SECRET_KEY=           # empty until payments are approved; sk_test_ for testing
PAYMONGO_PUBLIC_KEY=
PAYMONGO_WEBHOOK_SECRET=
PAYMONGO_ALLOW_LIVE=false      # live keys are refused unless this is true
```

The `R2_*` variables stay empty. Nothing requires them while both disks are local.

## 4. Database (PostgreSQL on the VPS)

```bash
sudo apt install postgresql            # PostgreSQL 16 on Ubuntu 24.04
sudo -u postgres createuser --pwprompt demoverse
sudo -u postgres createdb --owner=demoverse demoverse
```

- By default PostgreSQL listens on **localhost only** (`listen_addresses = 'localhost'`) and uses password (scram-sha-256)
  login for `127.0.0.1`. Keep it that way, and **do not open port 5432** in the firewall.
- All migrations are portable: they use only the schema builder, with no raw SQL and no SQLite-only features. JSON and boolean
  columns, foreign keys, unique indexes and the `page_views` upsert all work on PostgreSQL. Case-insensitive search
  uses `lower(column) like ? escape '!'`, which behaves the same on both databases.
- Differences from SQLite:
  - PostgreSQL enforces string lengths (`varchar(255)`). The data copy (§11) checks every value first.
  - Unsigned integers become signed. The largest stored size is a 500 MB video, far below the 2 GB limit.

## 5. File storage on the VPS

| Disk | Folder | Contents | Reached through |
|---|---|---|---|
| `public` | `storage/app/public` | avatars, covers, portfolio art, project images and videos, video posters | `https://your-domain/storage/...` via the `public/storage` symlink, served directly by Nginx |
| `local` | `storage/app/private` | message images, group-chat avatars (plus temporary video chunks) | **Only** through the app: `/messages/attachments/{id}` and the group avatar route. These check that the viewer is an active participant who may see that message. Anyone else gets 404, and guests are sent to log in. |

- Run `php artisan storage:link` once. It creates `public/storage → storage/app/public`.
  The private folder is **not** under `public/`, so no URL can reach it.
- Laravel's own signed `/storage/{path}` route for the private disk is switched off (`config/filesystems.php`). Private files
  are served only by the authorized controllers. They are sent with `Cache-Control: private`, a sandboxing
  `Content-Security-Policy` and `nosniff`.
- `php artisan demoverse:check-services` verifies that:
  - both folders are writable
  - the `public/storage` link exists
  - the private folder is outside the web root
  - there is enough free disk space
- Disk space: uploads live on the VPS's NVMe disk. Free members get 1 GB and Premium members 20 GB of quota, but the
  real limit is the VPS disk. Watch it (`df -h`), and choose a plan with room for growth.
  Video uploads are assembled in `storage/app/private/video-chunks` first, so they need temporary space too.

## 6. Email (Resend)

- Locally, `MAIL_MAILER=log` writes emails to `storage/logs/laravel.log`, and nothing is sent.
- Production setup:
  1. Create a Resend account.
  2. **Verify your domain**: add the SPF/DKIM (and recommended DMARC) DNS records Resend shows.
  3. Create an API key.
  4. Use the SMTP settings in §3. No extra PHP package is needed.
- Emails the app sends:
  - **Registration verification and password reset (Fortify):** sent immediately during the request.
  - **Activity notifications** (followers, messages, collaborations, commissions, billing, verification decisions): the
    in-app notification is stored immediately, and **the email is queued**. A slow or failing mail provider never breaks
    the action that triggered it. Requires the queue worker (§10).
  - **Contact form** forwarding: the message is always stored first, and a mail failure is only logged.
- Activity emails go only to verified addresses of members who left email notifications on.

## 7. Server requirements and setup

Hostinger VPS: KVM 1 is enough to start (1 vCPU, 4 GB RAM). Choose KVM 2 if you expect many videos, because FFmpeg is
CPU-heavy. Disk size is the main constraint for uploads.

```bash
sudo apt update && sudo apt upgrade
sudo apt install nginx postgresql supervisor ffmpeg certbot python3-certbot-nginx restic unattended-upgrades git unzip
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
sudo adduser deploy && sudo usermod -aG www-data deploy      # deploy as this user, not root
```

- Disable SSH password login once your SSH key works: set `PasswordAuthentication no` in `/etc/ssh/sshd_config`.
- `unattended-upgrades` installs security updates automatically.

**FFmpeg:** with `FFMPEG_BINARY`/`FFPROBE_BINARY` set, new gallery videos are converted on the queue to web-friendly
H.264 MP4 with a poster frame. If conversion fails, the original is kept. To convert existing videos:
`php artisan demoverse:process-videos --dry-run`, then run it without `--dry-run`.

**App folder and permissions:**

```bash
sudo mkdir -p /var/www/demoverse && sudo chown deploy:www-data /var/www/demoverse
# as deploy: clone the repository into /var/www/demoverse (the VPS needs read access, e.g. a GitHub deploy key)
cd /var/www/demoverse
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +   # new files inherit the www-data group
```

Run Artisan commands that write files as the web user, so logs and caches stay writable:
`sudo -u www-data php artisan …`. Run `git` and `composer` as `deploy`.

## 8. Nginx and the web document root

The document root is **`/var/www/demoverse/public`**. Nothing above it (`.env`, `storage/`, `vendor/`) may be served.

`/etc/nginx/sites-available/demoverse`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name your-domain.example www.your-domain.example;
    root /var/www/demoverse/public;

    index index.php;
    charset utf-8;
    client_max_body_size 16M;
    server_tokens off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Public uploads: static files only, never executed, never MIME-sniffed.
    location ^~ /storage/ {
        add_header X-Content-Type-Options nosniff always;
        add_header Cache-Control "public, max-age=2592000";
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/demoverse /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Only `index.php` is executed. A `.php` file inside `public/storage` would be served as a download, never run.

## 9. HTTPS (Let's Encrypt)

1. Point the domain's DNS `A` (and `AAAA`) records at the VPS IP.
2. Issue the certificate:
   ```bash
   sudo certbot --nginx -d your-domain.example -d www.your-domain.example --redirect
   sudo certbot renew --dry-run       # renewal runs automatically from a systemd timer
   ```

With `APP_ENV=production` and an `https://` `APP_URL`, the app:
- always generates https links
- sets secure, HttpOnly session cookies
- sends `Strict-Transport-Security` on HTTPS responses

## 10. Queue worker and cron jobs

The queue carries notification emails and video conversion. The scheduler runs `demoverse:prune-uploads` daily
(removes abandoned uploads and stale video chunks) and `demoverse:premium-maintain` hourly.

**Cron** (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/demoverse && php artisan schedule:run >> /dev/null 2>&1
```

**Queue worker** (`/etc/supervisor/conf.d/demoverse-worker.conf`):

```ini
[program:demoverse-worker]
command=php /var/www/demoverse/artisan queue:work --sleep=3 --tries=3 --timeout=1900 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=1900
redirect_stderr=true
stdout_logfile=/var/www/demoverse/storage/logs/worker.log
```

`--timeout` exceeds `FFMPEG_TIMEOUT` (1800 s), so long video conversions are not killed. One process is right for one vCPU.

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
```

After every deployment, run `sudo -u www-data php artisan queue:restart`.

Check the setup with `php artisan schedule:list` and `php artisan queue:failed`.

(`QUEUE_WORK_VIA_SCHEDULER=true` only exists for hosts without long-running processes. Keep it `false` here.)

## 11. Database migration procedure

**Every deployment:**
1. Back up the database (§12).
2. Run `sudo -u www-data php artisan migrate --force`. The migrations in this project are additive.
3. Never run `migrate:rollback` in production. Fix forward with a new migration.

**First launch: moving the existing local data (SQLite → PostgreSQL, PC files → VPS):**

1. Stop the local server.
2. Back up `database/database.sqlite` (with any `-wal`/`-shm` files) and `storage/app/` somewhere safe.
3. On the VPS, with the empty database from §4, run `sudo -u www-data php artisan migrate --force`.
4. Copy the database file to a private folder on the VPS, **not** under `/var/www`:
   ```bash
   scp database/database.sqlite deploy@VPS:/home/deploy/import/database.sqlite
   ```
5. Copy the data. Check first with `--dry-run`, which reports the schema, column lengths and row counts:
   ```bash
   sudo -u www-data php artisan demoverse:copy-database --sqlite=/home/deploy/import/database.sqlite --dry-run
   sudo -u www-data php artisan demoverse:copy-database --sqlite=/home/deploy/import/database.sqlite
   ```
   - It copies every table in foreign-key order with the original ids, then resets the PostgreSQL id sequences.
   - It never deletes or overwrites: rows that already exist are skipped, so it is safe to re-run after an interruption.
   - It only reads the SQLite file.
   - It finishes by confirming every source row is present.
   - Sessions, cache and queued jobs are not copied, so members sign in again.

   (This was rehearsed against the real local data into a scratch database: every row copied, and the source was unchanged.)
6. Copy the uploaded files with the same paths, leaving out temporary video work folders. From the project folder on your PC (Git Bash):
   ```bash
   tar -czf uploads.tgz -C storage/app --exclude='private/video-chunks' --exclude='private/video-processing' public private
   scp uploads.tgz deploy@VPS:/home/deploy/import/
   # on the VPS:
   sudo tar -xzf /home/deploy/import/uploads.tgz -C /var/www/demoverse/storage/app
   sudo chown -R www-data:www-data /var/www/demoverse/storage/app/public /var/www/demoverse/storage/app/private
   ```
   The database rows already point at the `public` and `local` disks, so nothing needs repointing.
7. Set `APP_KEY` to the same value as the local `.env`.
8. Run `sudo -u www-data php artisan optimize`, then verify (§15).
9. Once verified, delete `/home/deploy/import/` (it contains user data). Your PC backup from step 2 remains.

## 12. Off-server backups

The VPS disk holds everything: database, artwork, chat images. A backup on the same server is not a backup.
Use **restic**. It is encrypted, deduplicated and incremental, and it can store to any off-server target: Backblaze B2,
any S3-compatible storage, or another machine over SFTP.

| What | Where on the VPS |
|---|---|
| PostgreSQL | `pg_dump` custom-format file |
| Public uploads | `/var/www/demoverse/storage/app/public` |
| Private uploads | `/var/www/demoverse/storage/app/private` (temporary `video-chunks` and `video-processing` excluded) |
| Configuration | `/var/www/demoverse/.env` (contains `APP_KEY`; the repository is encrypted) |

`/etc/demoverse-backup.env` (`chmod 600`, owned by root):

```bash
export RESTIC_REPOSITORY="sftp:backup@backup-host:/srv/restic/demoverse"   # or s3:/b2: URL
export RESTIC_PASSWORD="<long random passphrase — store it in a password manager too>"
# plus the storage provider's credentials if using B2/S3, e.g. B2_ACCOUNT_ID / B2_ACCOUNT_KEY
```

`/usr/local/bin/demoverse-backup` (`chmod 700`):

```bash
#!/usr/bin/env bash
set -euo pipefail
source /etc/demoverse-backup.env
APP=/var/www/demoverse
DUMPS=/var/backups/demoverse
mkdir -p "$DUMPS" && chmod 700 "$DUMPS"

sudo -u postgres pg_dump --format=custom demoverse > "$DUMPS/demoverse-$(date +%F-%H%M).dump"

restic backup --tag demoverse \
  "$DUMPS" "$APP/storage/app/public" "$APP/storage/app/private" "$APP/.env" \
  --exclude "$APP/storage/app/private/video-chunks" --exclude "$APP/storage/app/private/video-processing"

restic forget --tag demoverse --keep-daily 7 --keep-weekly 4 --keep-monthly 6 --prune
find "$DUMPS" -name 'demoverse-*.dump' -mtime +3 -delete
```

```bash
source /etc/demoverse-backup.env && restic init      # once
sudo crontab -e                                      # root
15 3 * * * /usr/local/bin/demoverse-backup >> /var/log/demoverse-backup.log 2>&1
```

- **Before every migration**, also run `sudo /usr/local/bin/demoverse-backup`.
- **Test a restore** before launch and every few months:
  ```bash
  restic restore latest --target /tmp/restore-test
  sudo -u postgres createdb demoverse_restore_test
  sudo -u postgres pg_restore --no-owner -d demoverse_restore_test /tmp/restore-test/var/backups/demoverse/<file>.dump
  ```
  Afterwards, drop the test database and `/tmp/restore-test`.
- Losing `RESTIC_PASSWORD` makes the backups unreadable. Losing `APP_KEY` breaks sessions and two-factor login. Keep both
  in a password manager.
- Hostinger VPS snapshots, if your plan includes them, are a useful extra. They stay with the same provider, so they
  do not replace off-server backups.

## 13. Deployment commands

```bash
cd /var/www/demoverse
sudo /usr/local/bin/demoverse-backup                         # database + files, off-server
git fetch --tags && git checkout <release-tag>                # as deploy
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build                                       # or upload public/build built on your PC
sudo -u www-data php artisan down --render="errors::503"      # optional, for migrations
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize                         # caches config, routes, views, events
sudo -u www-data php artisan up
sudo -u www-data php artisan queue:restart
sudo systemctl reload php8.4-fpm                              # refresh OPcache
sudo -u www-data php artisan demoverse:check-services --write
```

`storage/` and `.env` are not in git and are never touched by a deploy.
After editing `.env`, run `php artisan optimize` again: cached config ignores later `.env` changes.

## 14. Rollback procedure

1. `git checkout <previous-release-tag>`, then:
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   npm ci && npm run build
   sudo -u www-data php artisan optimize
   sudo -u www-data php artisan queue:restart
   sudo systemctl reload php8.4-fpm
   ```
2. Leave the database as it is. Migrations are additive, so the previous code keeps working with the newer schema.
3. Only if data was damaged:
   1. `php artisan down`.
   2. Restore the pre-deploy dump into a **new** database: `createdb demoverse_restored`, then `pg_restore --no-owner -d demoverse_restored …`.
   3. Point `DB_DATABASE` at it.
   4. Run `php artisan optimize`, then `up`. Keep the damaged database until you are sure.
4. Uploaded files are never changed by a deploy. Restore individual files from restic if needed.

## 15. Post-deployment verification

- [ ] `sudo -u www-data php artisan demoverse:check-services --write` reports no red items:
  - debug off, https URL, secure cookies
  - PostgreSQL connection
  - Resend SMTP
  - both folders writable, `public/storage` link present, private folder outside the web root
  - FFmpeg found, PayMongo mode
- [ ] `https://your-domain/up` returns 200, and `http://` redirects to `https://`.
- [ ] Home, Explore, a profile and a project page load with styles. Images load from `https://your-domain/storage/...`.
- [ ] Register a new account: the verification email arrives and the link works. Forgot password: the email arrives and the reset works.
- [ ] Upload an avatar and a portfolio image, then reload: both display. Upload a short video: after a minute it plays and has a poster.
- [ ] Send a message with an image. A second account that is not in the conversation gets 404 on its URL, and a
      logged-out visitor is sent to login. Guessing `https://your-domain/storage/messages/...` returns 404.
- [ ] Follow someone who has email notifications on: the in-app notification appears instantly, and the email arrives within seconds.
- [ ] `php artisan schedule:list` shows the jobs. `sudo supervisorctl status` shows the worker RUNNING. `php artisan queue:failed` is empty.
- [ ] An unknown URL shows the styled 404 page, not a stack trace.
- [ ] `storage/logs/` has no new errors, and the first nightly backup appears in `restic snapshots`.

## 16. Known limitations

- **Single server:** the app, database and files share one VPS. If it is down, the site is down. Restore time
  depends on the off-server backups (§12).
- **You are the system administrator:** OS and PHP updates, firewall and SSH security are your responsibility
  (`unattended-upgrades` covers security patches).
- **Disk capacity:** artwork and videos fill the VPS disk. Upgrading the plan or moving uploads to object storage later is
  possible without code changes (appendix).
- **Video conversion** uses CPU. On 1 vCPU, a long video can slow the site while it converts. Keep one worker, or move to KVM 2.
- **Resend free tier** has daily and monthly caps. Busy group chats with email notifications on can reach them, and members can
  turn emails off in Settings.
- **PayMongo:** live payments stay blocked until `PAYMONGO_ALLOW_LIVE=true` and live keys are set deliberately.
- Quick tunnels (`trycloudflare.com`) are for demos only: no uptime guarantee, and the URL changes on every start.

## Appendix: moving uploads to Cloudflare R2 later (optional)

The code already supports R2, and nothing needs to change in the app. When the disk becomes too small:

1. Create a public bucket and a separate **private** bucket. Set the `R2_*` and `R2_PRIVATE_BUCKET` variables.
2. Copy the files:
   ```bash
   php artisan demoverse:copy-storage public r2 --update-records
   php artisan demoverse:copy-storage local r2_private --update-records
   ```
   Copies are re-runnable, and the originals are kept.
3. Set `DEMOVERSE_UPLOADS_DISK=r2` and `DEMOVERSE_PRIVATE_DISK=r2_private`, then run `php artisan optimize`.

`check-services` then also checks the R2 settings, and refuses a private bucket shared with the public one.
