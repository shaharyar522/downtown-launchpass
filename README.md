# Downtown LaunchPass

Launch registration and voucher management system for **Downtown** (Good Mood Food), the Huddersfield restaurant.

Customers scan a QR code or open `/register`. They enter their name, email, phone and expected visiting time, and get a unique discount voucher straight away. Restaurant staff manage everything from a simple admin panel at `/admin`.

📘 **Non-technical walkthrough with screenshots: [docs/CLIENT-DEMO-GUIDE.md](docs/CLIENT-DEMO-GUIDE.md)**

> This is an **interest-registration** system. A visiting time is **not** a reservation. There is no seat capacity, no booking, no payment and no till/POS integration. Staff mark vouchers as redeemed by hand.

---

## Tech stack

| Layer | Choice |
|---|---|
| Backend | Laravel 12 (PHP 8.2+) |
| Frontend | Blade + Bootstrap 5.3 + vanilla JS. No Node build step. |
| Database | MySQL / MariaDB |
| Email | SMTP, sent synchronously. No queue worker needed. |
| QR codes | `bacon/bacon-qr-code` for SVG, plus a built-in pure-PHP PNG writer |
| PDF | `barryvdh/laravel-dompdf` |
| Excel export | Built-in pure-PHP `.xlsx` writer. No `zip` extension needed. |
| Charts | Chart.js (CDN) |

The app runs on standard cPanel/shared hosting. It needs no Redis, Docker, Node process or VPS. It does **not** require the PHP `gd`, `zip` or `intl` extensions.

---

## Quick start (local)

```bash
composer install
cp .env.example .env          # then set DB_* values
php artisan key:generate
php artisan migrate --seed     # creates tables + default 12 PM–9 PM time slots
php artisan admin:create       # creates your admin login (prompts for details)
php artisan serve              # http://127.0.0.1:8000/register
```

- Public form: `/register`
- Admin login: `/admin/login`
- Permanent QR link: `/go/downtown-launch`

Run the automated tests with `php artisan test`. They use in-memory SQLite (`pdo_sqlite`).

For production installation see **[DEPLOYMENT.md](DEPLOYMENT.md)**.

---

## Features

### Public website
- Brand-matched registration page using Downtown's logo, red/black/yellow palette and food photography. Mobile-first.
- Form fields: full name, email, phone (with country code), expected visiting time, and a consent checkbox with a privacy policy link.
- Visiting times come from the admin panel. "I might not be able to visit" is shown as a separate option.
- Live countdown to opening day. The opening date and all text are editable by the admin.
- Validation on both browser and server.
- Duplicate protection: emails are case-insensitive, and phone numbers are normalised, so `07700 900123` and `+44 (7700) 900-123` count as the same number.
- Double-submit protection: the button is disabled on click, a one-time submission token is used, a lock is taken per email, and the database has unique indexes.
- Spam and abuse protection: a honeypot field and rate limiting (5 per minute and 20 per hour per IP).
- Success page shows the voucher in the format the admin selected.
- Signed voucher links (`/voucher/{code}?signature=…`) open the voucher page, PDF download and in-browser PNG download.
- "Registrations closed" page, QR "unavailable" page, and friendly 403/404/419/429 pages.

### Vouchers
- Unique, cryptographically random, easy-to-read codes such as `DT-DEC26-A8K92`. The prefix is configurable and the month/year comes from the opening date. Ambiguous characters (0/O, 1/I/L) are never used.
- Percentage or fixed-amount discounts. The currency is configurable (GBP by default).
- Configurable expiry date, heading, description, instructions and terms. Voucher generation can be turned on or off.
- **Display format** (switchable at any time): *Special Voucher Card*, *Simple Voucher Code* or *Both*. All formats use the same single code.
- Card format adds a branded card in the email, a PDF attachment, a PDF download link, and a PNG download drawn in the browser on a canvas (no server image libraries needed).
- Each voucher keeps a **snapshot** of its terms. Changing settings later never silently changes vouchers already issued.
- Resending an email always reuses the original code. An admin can *explicitly* replace a code or apply the current terms.
- Statuses: Generated, Sent, Redeemed, Expired and Cancelled. Expiry is shown automatically, and redemption and cancellation are set by hand.

### Emails
- Customer confirmation (subject, intro and sign-off are editable, with placeholders) and admin notification (one or more recipients, which can be added later).
- SMTP details are saved in the admin panel. The password is encrypted, never shown again, and removed from error logs.
- Every send attempt is logged. Failed emails can be retried one by one, in bulk, or automatically by cron. Failures never lose a registration.
- A test email button. The admin notification is never sent twice for the same registration.

### Admin panel
- Dashboard with 8 live statistics and 3 charts (registrations by day, by time slot, and by status), plus recent registrations. All figures come from the database.
- Registrations: search (name, email, phone, voucher code), filter (date range, time slot, status), pagination, detail view, status update, email history, resend, and delete with confirmation.
- Export to CSV or Excel (`.xlsx`), respecting the active filters.
- Vouchers table with search, status filter, and redeem/cancel actions.
- Time slots: add, edit, delete, activate/deactivate, reorder, and edit the "might not visit" option.
- Launch settings, voucher settings with live email previews for all 3 formats, email settings, general settings (logo/photo upload, timezone, currency, data retention), and QR code management.
- Admin profile and password change, and password reset by email.

### Security and privacy
- Separate admin authentication with hashed passwords, login rate limiting, session regeneration, encrypted sessions and CSRF protection.
- All admin routes protected. `noindex` and `no-store` headers on the admin area. Security headers on every response.
- Server-side validation everywhere. Eloquent and the query builder protect against SQL injection, and Blade escaping protects against XSS.
- Safe redirects: QR destinations must be `http(s)` URLs or site paths. `javascript:`, `//host`, embedded credentials and similar are rejected.
- Uploads are images only (no SVG), stored under random file names, and script execution is blocked in `public/uploads`.
- CSV/Excel exports are protected against formula injection.
- Privacy: minimal data, explicit consent with a timestamp, editable privacy text, deletion of any registration, and an optional automatic retention period. *The legal text is a starting template and should be reviewed by the business. The app does not claim automatic legal compliance.*

---

## Artisan commands

| Command | Purpose |
|---|---|
| `php artisan admin:create` | Create an admin, or reset an existing admin's password. Options: `--name= --email= --password=`, or `--generate` for a random password. |
| `php artisan emails:retry-failed` | Retry failed customer emails (same codes) and missed admin notifications |
| `php artisan vouchers:expire` | Mark vouchers past their expiry date as Expired |
| `php artisan registrations:purge [--dry-run]` | Delete registrations older than the retention period (0 = never) |

All three maintenance commands run automatically if the optional cron job is set up (see DEPLOYMENT.md).

---

## Project structure (key files)

```
app/
  Console/Commands/       admin:create, emails:retry-failed, vouchers:expire, registrations:purge
  Http/Controllers/       Public: Registration, Voucher, QrRedirect, Page
  Http/Controllers/Admin/ Auth, PasswordReset, Dashboard, Registration, Voucher, TimeSlot,
                          Settings, EmailSettings, QrCode, Profile
  Http/Requests/          StoreRegistrationRequest
  Mail/                   CustomerVoucherMail, AdminRegistrationMail, TestMail
  Models/                 Admin, Registration, Voucher, TimeSlot, Setting, EmailLog
  Services/               RegistrationService, VoucherService, EmailService, SettingsService,
                          QrCodeService, PdfService, ExportService, XlsxWriter
  Support/UrlSafety.php   QR redirect validation
config/launchpass.php     Default values for every admin setting
resources/views/          public/, admin/, emails/, pdf/, components/, layouts/
tests/Feature/            59 feature tests
```
