# KAISER Fire Protection — Customer Webpage (Module 1)

A PHP + MySQL customer-facing website for a fire protection contractor, built from your wireframes: public landing page, login/register, logged-in home, service catalogue, appointment booking, equipment sales with Stripe checkout, and job applications.

> **Company name**: I used "KAISER" as a placeholder, guessed from the `info@kaiser` email shown in your footer wireframe. Change it in one place: `config/app.php` → `SITE_NAME`.

---

## 1. Install into XAMPP

1. Copy the whole `firesafe` folder into your XAMPP `htdocs` directory, e.g. `C:\xampp\htdocs\firesafe` (Windows) or `/Applications/XAMPP/htdocs/firesafe` (Mac).
2. Start **Apache** and **MySQL** from the XAMPP control panel.

## 2. Import the database

1. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Click **Import**, choose `database/schema.sql`, and run it.
   - This creates the `kaiser_fire` database with all tables and seeds the 3 service categories + 6 sample products.
3. If your MySQL root user has a password (rare on default XAMPP), update it in `config/db.php`.

## 3. Configure the site

Open `config/app.php` and adjust:
- `SITE_NAME` — your real company name
- `SITE_URL` — must match your actual local path, e.g. `http://localhost/firesafe`
- `SITE_EMAIL`, `SITE_PHONE`, `SITE_FAX`, `SITE_ADDRESS` — footer contact details
- `DELIVERY_FEE`, `SST_RATE` — pricing rules used on the cart

## 4. Set up Stripe (for the sale.php checkout)

1. Create a free account at https://dashboard.stripe.com (test mode is fine for development).
2. Copy your **test** Publishable key and Secret key from https://dashboard.stripe.com/test/apikeys.
3. Paste them into `config/stripe.php`.
4. Test payments using Stripe's test card `4242 4242 4242 4242`, any future expiry date, any CVC.

No Composer / Stripe SDK install needed — checkout is done with plain cURL calls to Stripe's REST API (see `stripe/create-checkout-session.php`).

## 5. Open the site

Visit `http://localhost/firesafe/index.php`.

---

## Page map

| File | Access | Purpose |
|---|---|---|
| `index.php` | Public | Landing page — hero, About, 3 service cards |
| `login.php` | Public | Sliding sign-in / sign-up panel |
| `home.php` | Logged-in | Post-login landing — About/Quality Policy, 3D fire extinguisher, Standards list |
| `product.php` | Logged-in | 3 tabbed service categories with full descriptions |
| `appointment.php?type=installation\|maintenance` | Logged-in | Booking form → `appointments` table |
| `sale.php` | Logged-in | Equipment catalogue + live cart + Stripe checkout |
| `job.php` | Logged-in | Job application form with CV upload |
| `success.php?type=appointment\|job\|order` | Logged-in | Shared confirmation screen |
| `staff-login.php` / `admin-login.php` | Public | Placeholders — Module 2 will build these out |

## Notable implementation decisions (please review)

- **"Logout on browser close"** is implemented as a session cookie with `lifetime = 0`, which expires the moment the browser is fully closed (not just the tab). True tab-close detection isn't reliably possible in any browser, so this is the closest faithful equivalent. If you actually meant an *idle timeout* (e.g. auto-logout after 15 minutes of inactivity), let me know and I'll add that instead.
- **Emails are not actually sent yet.** The appointment/job success messages promise a follow-up email, but no SMTP is configured. Wire up `PHPMailer` or your SMTP provider in `appointment.php` / `job.php` once you have mail credentials — I left clear insertion points but didn't want to guess your mail server.
- **Social login buttons** (Google/Facebook/GitHub/LinkedIn) on `login.php` are visual only — real OAuth needs API keys/app registration on each platform, which is its own scope.
- **CV uploads** are capped at 2MB, accept only `.pdf/.doc/.docx`, and are saved to `uploads/cv/` (which has a `.htaccess` blocking script execution as a safety measure).
- **Product/About/hero images** are all placeholder boxes (dashed pattern) — swap them for real photography by replacing the `.img-placeholder` divs with `<img>` tags.
- I added **"Make an Appointment" / "Shop Equipment" CTA buttons** at the bottom of each `product.php` tab. Your wireframe didn't show explicit buttons there, but the navigation flow needed a way to get from browsing services to actually booking/buying — flag it if you'd rather remove them.

## Tech notes

- Sessions/auth: plain PHP sessions + `password_hash()` — no external auth library.
- Cart: server-side session cart (`includes/cart.php`); prices are always re-read from the `products` table so nothing can be tampered with client-side.
- 3D extinguisher: built from primitive Three.js geometries (no external 3D model file), loaded from CDN (`cdnjs`/`unpkg`, r128 — the last version with a plain `<script>` global build). Drag to rotate, auto-rotates when idle.
