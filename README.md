# Koblanseed

Koblanseed is a Laravel web application with secure user authentication, a protected dashboard and a moderated photo and video gallery. Signed-in users can upload and manage photos and videos, view their account, change their password and sign out. Visitors can browse approved public photos and videos without an account.

Visitors can create a standard account on the **Sign up** page (`/register`). Administrators are never created through sign-up; use `php artisan user:create --admin` or `php artisan user:admin <email>`.

## Features

- **Sign up:** name, email and password, using the same password rules as password changes. Emails must be unique, new accounts are signed in straight away, and one IP address can submit the form at most 6 times a minute.
- **Login and logout:** email and password login, "Remember me", session regeneration on login, and full session invalidation on logout.
- **Brute-force protection:** 5 failed attempts per email and IP address, and 20 login attempts per minute per IP address.
- **Forgot and reset password:** Laravel's password broker. Links are single-use and expire after 60 minutes, and responses never reveal whether an email is registered.
- **Change password:** checks the current password and enforces the password rules. It signs out the user's other devices and keeps the current session signed in.
- **Dashboard:** the user's own name, email, membership date, active sessions and email status. Business statistics are clearly labelled placeholders.
- **Media uploads:** signed-in users upload JPG, PNG and WEBP photos (several at once, each with its own title and description) and MP4 or WEBM videos, with a preview and progress bar. They can edit, change the visibility of, or delete their own uploads on **My media**.
- **Public galleries:** `/gallery/photos` and `/gallery/videos` show only uploads that are both public and approved, with pagination, lazy-loaded thumbnails and a click-to-enlarge photo view.
- **Moderation:** every upload starts as pending. Administrators approve or reject it on **Moderation**. Editing an approved upload's title or description sends it back for review.
- **Security:** CSRF protection, a minimum 8-character password with upper- and lowercase letters and a number, and bcrypt hashing. Session cookies are encrypted and HttpOnly, and HTTPS-only in production. Authenticated pages are not cached. The app also sends clickjacking and referrer protection headers, and rejects requests for hosts other than `APP_URL` outside local development.

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL 8.0+ |
| Frontend | Blade templates, Bootstrap 5.3, Bootstrap Icons, vanilla JavaScript (loaded from CDNs; no Node build step) |
| Email | Laravel Mail and Notifications over SMTP |
| Testing | PHPUnit feature tests, Laravel Pint code style |

## Requirements

- PHP 8.3 or newer with the `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer` and `xml` extensions.
- Composer 2.
- MySQL 8.0 or newer.
- An SMTP account, for password reset emails in production.

## Local installation

```sh
git clone https://github.com/etienneseed/KOBLANSEED.COM.git koblanseed
cd koblanseed
composer install
cp .env.example .env
php artisan key:generate
```

Create the local and testing databases. Replace `change-me` with a password of your choice:

```sql
CREATE DATABASE koblanseed CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE koblanseed_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'koblanseed'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON koblanseed.* TO 'koblanseed'@'localhost';
GRANT ALL PRIVILEGES ON koblanseed_testing.* TO 'koblanseed'@'localhost';
```

Set `DB_PASSWORD` in `.env`, then run the migrations and create a user:

```sh
php artisan migrate
php artisan db:seed          # optional: creates test@example.com / password (skipped in production)
php artisan user:create      # prompts for name, email and password
php artisan user:admin you@example.com   # optional: lets that user moderate uploads
```

## Environment configuration

All settings come from environment variables in `.env`. `.env` is ignored by git; never commit it.

| Variable | Purpose |
|---|---|
| `APP_ENV`, `APP_DEBUG` | `local`/`true` for development; `production`/`false` on a live server |
| `APP_KEY` | Encryption key. Generate once with `php artisan key:generate` and keep it stable |
| `APP_URL` | The public address. In production, requests for any other domain are rejected, and links use `https://` when it does |
| `DB_*` | MySQL host, port, database, user and password |
| `SESSION_*` | Database sessions, encrypted, 120-minute lifetime. Cookies are HTTPS-only automatically when `APP_URL` starts with `https://` |
| `MAIL_*` | Mail transport. `log` writes emails to `storage/logs`; `smtp` sends them |
| `AUTH_PASSWORD_RESET_EXPIRE` | Minutes a reset link stays valid (default 60) |
| `AUTH_PASSWORD_RESET_THROTTLE` | Seconds before another reset link can be requested for the same account (default 60) |
| `MEDIA_*` | Upload limits, storage disk and optional `ffmpeg` path. See [Media uploads](#media-uploads) |

`.env.example` is the development template; `.env.production.example` is the production template.

## Media uploads

### Storage

- **Where files go:** uploads are stored on the `MEDIA_DISK` filesystem disk (default `local`, which is `storage/app/private`). That folder is outside the web root, so files have no public URL.
- **How files are served:** every photo, thumbnail and video is served through the app at `/media/{id}/file` or `/media/{id}/thumbnail`. Public, approved media is served to everyone. Private, pending and rejected media is served only to its owner and administrators; everyone else gets a 404. Videos support HTTP range requests, so they can stream and seek.
- **File names:** each file is saved under a random 40-character name, with an extension worked out from its detected content type. The uploaded file name is only stored as metadata, and is never used in a path.
- **Deleting:** deleting an upload deletes its files. If saving an upload fails, any files already written are removed.
- **Cloud storage:** install the adapter first (`composer require league/flysystem-aws-s3-v3 "^3.0"` for S3), configure the `AWS_*` variables, then set `MEDIA_DISK=s3`. Files are then served through short-lived signed URLs.

### Validation

- **Photos:** JPG, PNG or WEBP, up to `MEDIA_MAX_PHOTO_KB` (default 10 MB) and `MEDIA_MAX_PHOTO_DIMENSION` pixels (default 6000) per side, and at most `MEDIA_MAX_PHOTOS_PER_UPLOAD` (default 10) per upload.
- **Videos:** MP4 or WEBM, up to `MEDIA_MAX_VIDEO_KB` (default 100 MB).
- **Content checks:** the type is checked from the file's contents, not its name or the browser's claim. PHP, HTML, JavaScript, SVG, GIF and all other types are rejected.
- **Titles and descriptions:** every upload has a title (up to 255 characters) and a description. Descriptions are optional unless `MEDIA_DESCRIPTION_REQUIRED=true`, and can be up to `MEDIA_DESCRIPTION_MAX_LENGTH` characters (default 2000).
- **Rate limit:** each user can upload `MEDIA_UPLOADS_PER_MINUTE` times a minute (default 10).

### Thumbnails

- **Photos:** a 600-pixel-wide JPEG thumbnail is created with PHP's GD extension. It also removes the original's metadata, such as GPS location, from what galleries load. The full-size original keeps its metadata.
- **Videos:** a thumbnail is created only if `MEDIA_FFMPEG_PATH` points to `ffmpeg` (for example `sudo apt install ffmpeg`, then `MEDIA_FFMPEG_PATH=/usr/bin/ffmpeg`). Without it, videos show the player without a poster image. Galleries never download a video until the visitor presses play.

### Server upload limits

The app's limits only work if PHP and the web server accept uploads at least that large. With the defaults (10 photos of 10 MB each, or one 100 MB video), set:

| Setting | Where | Value |
|---|---|---|
| `upload_max_filesize` | `php.ini` (PHP-FPM) | `110M` |
| `post_max_size` | `php.ini` (PHP-FPM) | `120M` |
| `memory_limit` | `php.ini` (PHP-FPM) | `256M` (thumbnails of large photos) |
| `max_execution_time` / `max_input_time` | `php.ini` (PHP-FPM) | `120` or more on slow connections |
| `client_max_body_size` | Nginx `server` block | `120m` |
| `LimitRequestBody` | Apache (if set) | `125829120` |

If you lower these, lower the matching `MEDIA_*` values too. An upload larger than `post_max_size` is rejected with "The upload is larger than the server allows".

- **Limitation:** each file is uploaded in one request, so very large videos depend on a stable connection and generous server limits.
- **Future options:** chunked, resumable uploads (for example the tus protocol) or direct-to-cloud uploads with S3 presigned URLs.

### Administrators

Accounts created on the sign-up page are never administrators.

```sh
php artisan user:create --admin            # create an administrator
php artisan user:admin jane@example.com    # make an existing user an administrator
php artisan user:admin jane@example.com --revoke
```

## Running the application

```sh
php artisan serve
```

Open http://localhost:8000. Signed-out visitors are sent to the login page.

## Running the tests

The tests use the `koblanseed_testing` MySQL database (see `phpunit.xml`) and the in-memory `array` mailer, so no SMTP server is needed.

```sh
php artisan test             # full test suite
vendor/bin/pint --test       # code style check
```

## Production deployment

These steps work on any Linux server or hosting provider that runs PHP-FPM behind Nginx or Apache.

### 1. Create the production database

```sql
CREATE DATABASE koblanseed CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'koblanseed_app'@'localhost' IDENTIFIED BY '<long random password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES
    ON koblanseed.* TO 'koblanseed_app'@'localhost';
```

- Generate the password with `openssl rand -base64 32`.
- Use `'koblanseed_app'@'<app server IP>'` if MySQL runs on another server, and don't expose MySQL to the internet.
- The user gets no privileges outside this database. The `CREATE`/`ALTER`/`INDEX`/`DROP`/`REFERENCES` privileges are only needed by migrations.

### 2. Install the code

```sh
git clone https://github.com/etienneseed/KOBLANSEED.COM.git /var/www/koblanseed
cd /var/www/koblanseed
composer install --no-dev --optimize-autoloader --no-interaction
```

### 3. Configure the environment

```sh
cp .env.production.example .env
php artisan key:generate --force
```

Fill in `APP_URL` (your `https://` domain), the `DB_*` values and the `MAIL_*` values. Then confirm `APP_ENV=production` and `APP_DEBUG=false`.

- **APP_KEY:** keep a secure backup, for example in a password manager. Never change it on a live site: it would sign everyone out and make existing encrypted sessions unreadable.
- **Server-level variables:** if your host sets environment variables in its control panel, you can use those instead of a `.env` file.

### 4. Set file permissions

Run Artisan and Composer as the deploy user (`deploy` below). The web server user (`www-data`) only needs to write to `storage` and `bootstrap/cache`. The setgid bit (`g+s`) makes files the deploy user creates there, such as the cached config, belong to the `www-data` group, so the web server can still read them after `chmod 640`:

```sh
sudo chown -R deploy:www-data /var/www/koblanseed
sudo find /var/www/koblanseed -type f -exec chmod 644 {} \;
sudo find /var/www/koblanseed -type d -exec chmod 755 {} \;
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} \;
sudo chmod 640 .env
```

### 5. Run the migrations

```sh
php artisan migrate --force
```

`--force` confirms running migrations in production. Migrations only add or change tables.

- **Never run destructive commands on production.** That includes `migrate:fresh`, `migrate:reset`, `migrate:refresh`, `db:wipe` and `db:seed`.
- **Back up the database before each deployment** that includes new migrations.

### 6. Create the first user

```sh
php artisan user:create --admin
```

The command asks for a name, email and password and applies the same password rules as the app. The password is hashed before it is stored.

Leave out `--admin` for ordinary accounts. Administrators can approve and reject uploads.

### 7. Cache and optimize

```sh
php artisan optimize
chmod 640 bootstrap/cache/config.php
```

This caches the configuration, routes, events and views. Run it after every deployment and every `.env` change.

- **After a config change:** once the config is cached, `.env` is no longer read, so a changed setting has no effect until you run `php artisan optimize` again.
- **To undo it:** `php artisan optimize:clear` removes all the caches.
- **Protect the cached config:** `bootstrap/cache/config.php` contains `APP_KEY` and the database and SMTP passwords, so restrict it like `.env` every time you run `optimize`.

| Command | What it does | When to run |
|---|---|---|
| `composer install --no-dev --optimize-autoloader` | Installs production dependencies with an optimized class map | Every deployment |
| `php artisan config:cache` | Combines all config files into one cached file | Every deployment and `.env` change (included in `optimize`) |
| `php artisan route:cache` | Caches route registration | Every deployment (included in `optimize`) |
| `php artisan view:cache` | Precompiles all Blade templates | Every deployment (included in `optimize`) |
| `php artisan optimize:clear` | Removes all the caches | When troubleshooting stale settings |

### 8. Configure PHP OPcache

Enable OPcache in the PHP-FPM `php.ini` (for example `/etc/php/8.3/fpm/conf.d/10-opcache.ini`):

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.save_comments=1
```

- With `validate_timestamps=0`, PHP doesn't check files for changes. Reload PHP-FPM after every deployment (`sudo systemctl reload php8.3-fpm`) or code changes won't take effect.
- Also set `expose_php=Off` and `display_errors=Off`.
- Set the upload limits from [Server upload limits](#server-upload-limits) in the same `php.ini`.

### 9. Configure the web server and HTTPS

The document root must be the `public/` directory. Everything else, including `.env`, `storage`, `vendor` and the source code, must stay outside the web root.

Nginx example:

```nginx
server {
    listen 80;
    server_name your-domain.example;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.example;
    root /var/www/koblanseed/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/your-domain.example/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.example/privkey.pem;
    add_header Strict-Transport-Security "max-age=31536000" always;

    charset utf-8;
    client_max_body_size 120m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

- **Apache:** point `DocumentRoot` at `public/` with `AllowOverride All`. The included `public/.htaccess` handles the routing.
- **Certificates:** get a free TLS certificate from Let's Encrypt, for example with `certbot`.
- **Load balancers and proxies:** if HTTPS ends at a load balancer or proxy, the app still generates `https://` links in production when `APP_URL` starts with `https://`. The proxy must pass the original `Host` header.
- **One host only:** serve the site on the `APP_URL` host and redirect any other name (such as `www.`) to it, so the session cookie and reset links always use the same domain.

### 10. Configure email

Set these in `.env` with your provider's values. Port 587 uses STARTTLS; for port 465, set `MAIL_SCHEME=smtps`.

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.your-provider.example
MAIL_PORT=587
MAIL_USERNAME=<smtp username>
MAIL_PASSWORD=<smtp password>
MAIL_FROM_ADDRESS="no-reply@your-domain.example"
MAIL_FROM_NAME="Koblanseed"
```

- Run `php artisan optimize` after the change.
- Set up SPF and DKIM for the sender domain as your provider explains, so reset emails don't land in spam.
- Emails are sent during the request, so no queue worker is needed.

To test password reset emails:

1. Create a test user with `php artisan user:create`, using a mailbox you can read.
2. Open `https://your-domain.example/forgot-password` and request a link for that address.
3. Check that the email arrives and that its link starts with your `APP_URL` (`https://your-domain.example/reset-password/...`).
4. Set a new password with the link, then confirm the same link doesn't work a second time.

If the email doesn't arrive, check `storage/logs` for SMTP errors.

### 11. Updating an existing deployment

```sh
cd /var/www/koblanseed
php artisan down
git pull
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize
chmod 640 bootstrap/cache/config.php
sudo systemctl reload php8.3-fpm
php artisan up
```

### Production security checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`. Error pages show no stack traces.
- [ ] `APP_URL` is the `https://` domain, HTTP redirects to HTTPS, and HSTS is enabled.
- [ ] The session cookie has the `Secure`, `HttpOnly` and `SameSite=Lax` flags. Check in the browser's developer tools.
- [ ] The document root is `public/`. `https://your-domain.example/.env` and `/composer.json` return 404.
- [ ] `.env` and `bootstrap/cache/config.php` have `640` permissions, are owned by the deploy user, and `.env` isn't in git.
- [ ] Only `storage` and `bootstrap/cache` are writable by the web server.
- [ ] The database user has privileges on the application database only, and MySQL isn't reachable from the internet.
- [ ] SMTP credentials exist only in `.env` or the host's secret store.
- [ ] `APP_KEY` is backed up securely and never changes.
- [ ] Database backups are scheduled.

## Final verification checklist

Run these checks after each deployment:

- [ ] **Application startup:** `https://your-domain.example/up` returns 200, and `php artisan about` shows `production` with debug `OFF`.
- [ ] **Database connectivity:** `php artisan migrate:status` lists every migration as `Ran`.
- [ ] **Login:** a valid login opens the dashboard; a wrong password shows a generic error.
- [ ] **Logout:** "Log out" returns to the login page with "You have been signed out", and the browser's Back button doesn't show the dashboard.
- [ ] **Forgot password:** the form shows the same message for registered and unknown emails.
- [ ] **Password reset:** the emailed link uses the production domain and sets a new password once; reusing it fails.
- [ ] **Change password:** the current password is required, and afterwards only the new password logs in.
- [ ] **Media:** upload a photo and a video, approve them on Moderation, and check they appear in `/gallery/photos` and `/gallery/videos` while signed out. A private upload's file URL returns 404 when signed out.
- [ ] **Dashboard:** shows the signed-in user's own name, email and membership date, and the sidebar works on a phone.
- [ ] **Email delivery:** the reset email arrives in the inbox, not spam, from `MAIL_FROM_ADDRESS`.
- [ ] **Production security:** every item in the production security checklist above passes.

## Troubleshooting

| Problem | Fix |
|---|---|
| `500` error with a blank page | Check `storage/logs/laravel-*.log`, and make sure `storage` and `bootstrap/cache` are writable by the web server |
| `.env` changes have no effect | Run `php artisan optimize` (or `optimize:clear`); the config is cached |
| `No application encryption key has been specified` | Run `php artisan key:generate --force`, then `php artisan optimize` |
| `SQLSTATE[HY000] [2002]` or `[1045]` | Check the `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD` values, and that MySQL is running |
| `419 Page Expired` on forms | The session expired or the cookie wasn't saved. On plain `http://`, set `SESSION_SECURE_COOKIE=false` (development only) |
| Can't stay logged in over HTTPS behind a proxy | Make sure `APP_URL` starts with `https://`, then run `php artisan optimize` |
| `400 Bad Request` / host not trusted | The request's domain doesn't match `APP_URL`. Fix `APP_URL` or the DNS/proxy `Host` header |
| `429 Too Many Requests` | A rate limit was hit. Wait a minute and try again; the login page shows how many seconds are left |
| Reset email not received | Check the `MAIL_*` settings and the logs for SMTP errors. With `MAIL_MAILER=log`, emails go to `storage/logs` instead of being sent |
| Reset link points to the wrong domain | Set `APP_URL` to the production domain, make sure the proxy passes the original `Host` header, and run `php artisan optimize` |
| Uploads fail with "failed to upload" or "larger than the server allows" | Raise `upload_max_filesize`, `post_max_size` and `client_max_body_size` (see Server upload limits), then reload PHP-FPM and Nginx |
| Photos upload but have no thumbnail | Install the PHP GD extension, and raise `memory_limit` for very large photos |
| Videos have no poster image | Install `ffmpeg` and set `MEDIA_FFMPEG_PATH`, then run `php artisan optimize` |
| Code changes not visible after deployment | Reload PHP-FPM (OPcache) and run `php artisan optimize` |
