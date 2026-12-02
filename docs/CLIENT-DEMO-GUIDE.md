# Downtown LaunchPass: How It Works

**A simple system to build excitement for the new Downtown location, collect customer interest, and reward every sign-up with a launch discount voucher.**

---

## The idea in one minute

1. You put a **QR code** on posters, flyers, the shop window and social media.
2. Customers scan it and land on a **branded Downtown page**. They enter their name, email, phone number and the time they expect to visit on opening day.
3. They **instantly get a unique discount voucher** (for example 10% OFF) on screen **and by email**.
4. **You get an email** for every new sign-up.
5. You see **everyone who registered** in an easy admin panel, with live numbers and charts, and you can download the list to Excel.
6. On opening day, when a customer shows their voucher at the till, you tap **"Redeem"**, so the same voucher can't be used twice.

> Choosing a visiting time is **not a table booking**. It just tells you roughly how busy each hour will be, so you can plan staff and stock.

---

## What your customers see

### 1. The registration page
Uses Downtown's logo, colours and food photos. It shows a live countdown to opening day and takes about 30 seconds to fill in. No account or password is needed.

![Registration page](screenshots/1-registration-page.png)

It is designed for phones first, because most people will arrive from the QR code:

![Registration on mobile](screenshots/8-registration-mobile.png)

### 2. Their voucher, straight away
Each customer gets their **own unique code** (for example `DT-DEC26-A8K92`). They can copy it, download it as a **PDF**, or save it as an **image** to their phone gallery.

![Voucher](screenshots/2-voucher.png)

### 3. The confirmation email
A branded email with the opening date, their chosen visiting time, the voucher, how to use it, and the terms. The voucher PDF is attached.

![Customer email](screenshots/3-customer-email.png)

---

## What you (the restaurant) see: the admin panel

Log in at `yourdomain.com/admin`. Everything is in the menu on the left.

![Admin panel](screenshots/4-admin-panel.png)

| Menu | What it's for |
|---|---|
| **Dashboard** | Live totals: registrations, expected visitors, people who might not come, vouchers sent, and status counts. Charts show sign-ups per day, the busiest visiting hours, and statuses. |
| **Registrations** | The full customer list. Search by name, email, phone or voucher code. Filter by date, time or status. Open a customer to see everything, change their status (New → Contacted → Confirmed / Cancelled), resend their voucher email, or delete them. **Export to Excel or CSV.** |
| **Vouchers** | All vouchers in one place. Tap **Redeem** when a voucher is used in store, or **Cancel** one if needed. Vouchers past their expiry date show as *Expired* automatically. |
| **Time Slots** | The visiting times customers can pick (12 PM – 9 PM by default). Add, rename, hide or reorder them. |
| **Launch Settings** | Opening date, page heading and text, success message, privacy policy and terms. **Open or close registrations** with one switch. |
| **Voucher Settings** | The discount (% or £), expiry date, wording, and how the voucher looks: **Voucher Card**, **Simple Code**, or **Both**. You can preview each style before saving. |
| **QR Code** | Download the QR code as an image or a print-ready PDF poster. Change where it points at any time. |
| **Email Settings** | Which email address receives new sign-up alerts, the email account the system sends from, and a "send test email" button. |
| **General Settings** | Restaurant name, address, contact details, logo, main food photo, currency and timezone. |
| **Admin Profile** | Change your name, login email and password. |

It works on a phone and tablet too, so you can check sign-ups on the go:

![Admin on mobile](screenshots/5-admin-on-mobile.png)

![Registrations on tablet](screenshots/6-registrations-tablet.png)

---

## The QR code: print it once, use it forever

![QR poster](screenshots/7-qr-poster.png)

The printed QR code always goes through **your own permanent link** (`yourdomain.com/go/downtown-launch`). If you later want it to open your menu or website instead, change it in the admin panel. **You never need to reprint.** You can also switch the QR code off; anyone who scans it then sees a friendly "temporarily unavailable" page.

---

## Good to know

- **Every customer can register only once.** The same email or phone number can't be used twice, even if it's typed differently.
- **Changing the offer later doesn't affect vouchers already sent.** If you switch from 10% to 15%, earlier customers keep their 10% voucher with the same code.
- **Resending an email never creates a new code.** The customer always gets the same voucher.
- **There is no till integration.** Staff check the code on the admin panel and tap *Redeem*.
- **Customer data is private.** Only logged-in admins can see it. Admin pages are hidden from search engines, and any customer can be deleted on request. You can also turn on automatic deletion after a number of days.
- **Privacy text:** the privacy policy and terms included are a starting template. Please review them, or have them reviewed, before going live.

---

## Suggested live demo (about 5 minutes)

1. **Scan the QR code** with your phone (or open the registration link) and register with your own details.
2. Show the **voucher on screen**, and tap **Download PDF** or **Download PNG**.
3. Open your **email inbox** and show the voucher email.
4. Log in to the **admin panel** → **Dashboard**. The new registration appears in the numbers and charts.
5. **Registrations** → open your entry → change its status to *Confirmed* → click **Resend voucher email** (same code arrives again).
6. **Vouchers** → click **Redeem** on your voucher, as if you'd just used it at the till.
7. **Launch Settings** → change the opening date or heading → refresh the public page and show it updated instantly.
8. **Voucher Settings** → switch between **Card**, **Simple** and **Both** in the email preview.
9. **QR Code** → change the destination, scan again, and show that it now goes somewhere else with the same QR code.
10. **Registrations** → **Export Excel** to download the customer list.

---

## What we need from you to go live

- [ ] The **domain** or subdomain to use (for example `launch.downtownff.com`)
- [ ] The **opening date**, and the **discount** and **expiry date** for the voucher
- [ ] The **email address** that should receive new sign-up alerts
- [ ] An **email account** for sending vouchers (for example `noreply@downtownff.com`), with its password
- [ ] Approval of the **privacy policy and terms** wording
- [ ] (Optional) a different main food photo or logo
