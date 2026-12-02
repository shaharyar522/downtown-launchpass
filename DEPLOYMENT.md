# Deployment Guide: Shared Hosting (cPanel)

This guide installs Downtown LaunchPass on a standard cPanel shared hosting account. Replace `yourdomain.com` and `cpaneluser` with your own values.

---

## 1. Server requirements

| Requirement | Notes |
|---|---|
| PHP **8.2 or newer** (8.3+ recommended) | In cPanel: *Select PHP Version* / *MultiPHP Manager* |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `dom`, `curl`, `zlib`. These are standard on every host. `gd` is optional: if present, the logo also appears inside PDFs. |
| MySQL 5.7+ / MariaDB 10.3+ | One database and one user |
| SSL certificate | Use cPanel *SSL/TLS Status* → AutoSSL (free). This is needed for the "copy code" button and for secure cookies. |
| SMTP mailbox | For example `noreply@yourdomain.com` created in cPanel *Email Accounts* |
| SSH or Terminal | Recommended. cPanel → *Terminal*. Alternatives without SSH are noted below. |

Not needed: Node.js, Redis, Docker, a VPS, or a permanently running process.

---

## 2. Create the database

1. cPanel → **Manage My Databases** (MySQL® Databases).
2. Create a database, for example `cpaneluser_launchpass`.
3. Create a user with a strong password, for example `cpaneluser_lpuser`.
4. **Add the user to the database** with **ALL PRIVILEGES**.

Write down the database name, username and password.

---

## 3. Upload the application

Recommended layout: keep the code **outside** `public_html`, so only the `public` folder is web-accessible.

```
/home/cpaneluser/
├── launchpass/          ← the whole project (app, vendor, .env, storage…)
│   └── public/          ← the only web-accessible folder
└── public_html/
```

**Option A: Git or SSH**
```bash
cd ~
# upload or clone the project into ~/launchpass, then:
cd ~/launchpass
composer install --no-dev --optimize-autoloader
```

**Option B: no SSH**
1. On your own computer, run `composer install --no-dev --optimize-autoloader` inside the project.
2. Zip the whole project folder, **including `vendor/`**.
3. Upload the zip with cPanel **File Manager** to `/home/cpaneluser/` and **Extract**. Rename the folder to `launchpass`.

Do **not** upload your local `.env` file. You will create a production one in step 5.

---

## 4. Set the public document root

**Preferred: point the domain at `public/`**
- cPanel → **Domains** → *Manage* for `yourdomain.com` (or a subdomain such as `launch.yourdomain.com`).
- Set **Document Root** to `launchpass/public`.

**Alternative: when you can't change the document root (main domain fixed to `public_html`)**
1. Move the *contents* of `launchpass/public/` (including the hidden `.htaccess`) into `public_html/`.
2. Edit `public_html/index.php` so it points at the project folder and tells Laravel where the public files now live:
   ```php
   if (file_exists($maintenance = __DIR__.'/../launchpass/storage/framework/maintenance.php')) {
       require $maintenance;
   }
   require __DIR__.'/../launchpass/vendor/autoload.php';
   $app = require_once __DIR__.'/../launchpass/bootstrap/app.php';
   $app->usePublicPath(__DIR__);          // ← add this line
   $app->handleRequest(Request::capture());
   ```
   Logo and photo uploads will then be saved to `public_html/uploads`.

> The project also has a root `.htaccess` that routes to `/public` and blocks `.env`, `vendor`, `storage` and similar. It is a safety net if the document root ends up pointing at the project folder by mistake.

**The `.env` file must never be inside `public_html`.**

---

## 5. Environment configuration (`.env`)

```bash
cd ~/launchpass
cp .env.example .env
php artisan key:generate
```

Edit `.env` with File Manager or `nano .env`:

```dotenv
APP_NAME="Downtown LaunchPass"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpaneluser_launchpass
DB_USERNAME=cpaneluser_lpuser
DB_PASSWORD="your-db-password"

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true      # requires https
CACHE_STORE=file
QUEUE_CONNECTION=sync

QR_SLUG=downtown-launch          # QR link = https://yourdomain.com/go/downtown-launch
```

- `APP_DEBUG` **must** be `false` in production.
- `APP_URL` must be the exact public address. Voucher links, email links and the QR code are built from it.
- **Decide `QR_SLUG` before printing QR codes, and never change it afterwards.**

If you don't have SSH, generate the key locally with `php artisan key:generate --show` and paste the value into `APP_KEY=`.

---

## 6. SMTP configuration

You can leave the SMTP details out of `.env`. Enter them in the admin panel instead: **Admin → Email Settings**.

| Field | Typical cPanel value |
|---|---|
| SMTP host | `mail.yourdomain.com` (see cPanel → Email Accounts → *Connect Devices*) |
| Port / Encryption | `465` + SSL, **or** `587` + TLS |
| Username | the full mailbox address, e.g. `noreply@yourdomain.com` |
| Password | the mailbox password (stored encrypted) |
| Sender address | the same mailbox, e.g. `noreply@yourdomain.com` |
| Sender name | `Downtown` |
| Admin notification email | the manager's inbox. Separate several with commas. Can be added later. |

Tips:
- The sender address should belong to your domain, otherwise emails may be rejected or land in spam.
- In cPanel → **Email Deliverability**, make sure SPF and DKIM show as valid.
- Until SMTP details are saved, the app uses the `MAIL_*` values in `.env`. With `MAIL_MAILER=log`, emails are only written to `storage/logs/laravel.log`.

---

## 7. Storage permissions

```bash
cd ~/launchpass
chmod -R 775 storage bootstrap/cache
chmod 775 public/uploads
```
(With File Manager: right-click → *Change Permissions* → 775 on `storage`, `bootstrap/cache` and `public/uploads`.)

No `storage:link` symlink is required. Uploaded logos and photos are saved directly to `public/uploads/`.

---

## 8. Run migrations

```bash
cd ~/launchpass
php artisan migrate --force --seed
```

This creates all tables and the default time slots (12 PM – 9 PM, hourly). Running it again is safe: the seeder never overwrites slots you've edited.

Then cache the configuration for speed:
```bash
php artisan optimize
```
> **After any later change to `.env`, run `php artisan optimize` again** (or `php artisan optimize:clear`).

No SSH? Use cPanel → **Cron Jobs** to add a one-time job that runs `cd ~/launchpass && php artisan migrate --force --seed && php artisan optimize`. Let it run once, then delete it. Or run the commands from cPanel's **Terminal**.

---

## 9. Create the initial admin account

There are **no default credentials**. Create the first admin with:

```bash
php artisan admin:create
```
You'll be asked for a name, email and password (minimum 10 characters, with letters and numbers).

Non-interactive alternatives:
```bash
php artisan admin:create --name="Manager" --email="manager@downtownff.com" --generate
# prints a strong random password once
```
To reset a forgotten password from the server, run the same command with the existing email.

Log in at **https://yourdomain.com/admin/login**. Then:
1. **General Settings**: confirm the restaurant details, timezone (Europe/London) and currency (GBP).
2. **Launch Settings**: opening date, texts, privacy policy and terms (have them reviewed).
3. **Voucher Settings**: discount, expiry, format, and check the previews.
4. **Email Settings**: SMTP and the admin notification email, then *Send test email*.
5. **QR Code**: download the PNG/PDF for printing.

---

## 10. Cron job (optional, recommended)

The app works fully **without** cron, because all email is sent immediately. A single cron job adds housekeeping:
- retries failed emails every 30 minutes
- marks expired vouchers daily
- deletes old registrations if a retention period is set

cPanel → **Cron Jobs** → *Once Per Minute* (`* * * * *`):
```
cd /home/cpaneluser/launchpass && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```
(Check the PHP path with `which php`. On some hosts it is `/usr/local/bin/ea-php83` or similar.)

If your host limits cron frequency, `*/5 * * * *` (every 5 minutes) also works.

---

## 11. Testing emails

1. Admin → **Email Settings** → *Send a test email* to your own address. On success you'll see a green notification. If it fails, the exact SMTP error is shown, and it is also recorded in the delivery log at the bottom of that page.
2. Open `https://yourdomain.com/register` (in a private window) and register with your own email.
   - You should receive **"Your Downtown Launch Discount Voucher!"** in the selected format, with the PDF attached for card formats.
   - The admin inbox should receive **"New Restaurant Launch Registration - Downtown"**.
3. Check Admin → **Registrations** → your entry → *Email history*. Both emails should show **Sent**.
4. Delete the test registration afterwards (Registrations → 🗑).

Common SMTP errors:
| Error | Fix |
|---|---|
| `Connection refused` / timeout | Wrong host or port. Try 465+SSL, or 587+TLS. Some hosts block external SMTP, so use the host's own mail server. |
| `Authentication failed` / `535` | The username must be the full email address. Re-enter the password. |
| `Sender address rejected` | The sender address must be the authenticated mailbox or on the same domain. |

---

## 12. Testing QR code redirects

1. Admin → **QR Code**. Copy the permanent link (`https://yourdomain.com/go/downtown-launch`) and open it. It should land on the registration page.
2. Scan the on-screen QR code with a phone camera. Same result.
3. Change **Destination URL** to another page (for example `https://www.downtownff.com`), save, and scan again. It now goes to the new page. **The printed QR code does not change.**
4. Untick **QR code enabled**, save, and scan. A friendly "temporarily unavailable" page appears. Re-enable it afterwards.
5. Download the **PNG** (for designers and social media) and the **PDF poster** (ready to print).

The redirect uses HTTP 302 (temporary) on purpose. Phones and browsers never cache it, so destination changes apply instantly.

---

## Updating the application later

```bash
cd ~/launchpass
php artisan down
# upload new files / git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

## Security checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] HTTPS working, `SESSION_SECURE_COOKIE=true`
- [ ] Document root is `launchpass/public`, and `https://yourdomain.com/.env` returns 403/404
- [ ] Admin account created with a strong, unique password
- [ ] Privacy policy, consent text and terms reviewed by the business
- [ ] Test email sent successfully
- [ ] Database backups enabled (cPanel → Backup / JetBackup)
