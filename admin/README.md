# KAISER Fire Protection — Admin Webpage (Module 2)

This is the staff/admin back-office: Dashboard, Staff Management, Maintenance & Inventory, Calendar, Sales & Order Management, and Appointments — all reading and writing the **same `kaiser_fire` database** as your customer webpage (Module 1).

---

## 1. How this links to the customer webpage — read this first

Module 2 is **not** a separate website. It's designed to be dropped straight inside your existing Module 1 project folder, as an `admin/` subfolder:

```
KaiserAsage/                  ← your existing htdocs project (Module 1)
├── config/                   ← already exists (Module 1)
├── assets/                   ← already exists (Module 1)
├── index.php, home.php, ...  ← already exists (Module 1)
└── admin/                    ← NEW — everything in this zip goes here
    ├── includes/
    ├── ajax/
    ├── assets/
    ├── database/
    ├── login.php
    ├── dashboard.php
    └── ...
```

Because `admin/` sits **inside** your existing project, every admin page reaches up one level to reuse your existing config:
```php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/db.php';
```
That's the entire "link" — one shared `config/db.php`, one shared `kaiser_fire` database, two front-ends. You do **not** need a second database, a second XAMPP vhost, or any API between the two — they're one PHP application.

### Setup steps
1. Copy the `admin/` folder from this zip into the root of your existing Module 1 project (same level as `index.php`, `config/`, `assets/`).
2. Import the migration — this **adds** the tables/columns Module 2 needs on top of your existing data, it does not touch your existing rows:
   ```
   mysql -u root kaiser_fire < admin/database/module2_migration.sql
   ```
   (Or import it via phpMyAdmin: select your existing `kaiser_fire` database first, then Import this file.)
3. Visit `http://localhost/KaiserAsage/admin/login.php` (adjust the path to match your actual folder name).
4. Sign in with a seeded demo account — see the note on the login page. **Change or delete these before the site goes anywhere near production.**

### Wire up the two placeholder links in Module 1
Your customer site already has two placeholder pages — `staff-login.php` and `admin-login.php` — that currently show a "Coming in Module 2" message. Replace their contents with a redirect now that Module 2 exists:
```php
<?php
header('Location: admin/login.php');
exit;
```
Do this for **both** files. Now the "Staff Login" and "Admin" links in the customer site's profile dropdown take people straight into this dashboard.

### Why one shared login table, two login pages?
Both modules authenticate against the same `users` table. Module 1's `login.php` only ever creates/logs in `role = 'customer'` accounts. Module 2's `admin/login.php` only accepts `role IN ('admin','staff')`. A customer account can never sign into the admin panel and vice versa — the role check in `admin/includes/admin-auth.php` (`require_admin_login()`) enforces that.

---

## 2. What's real vs. what's a reasonable placeholder

Everything below is wired to live data and actually writes to the database:
- Login/logout, role-gated access
- Dashboard stats (revenue, active appointments, pending orders, staff utilisation) — computed live from `orders`, `appointments`, `staff_tasks`
- Staff Management — add staff/admin accounts, assign tasks (optionally linked to a job application), see real workload
- Maintenance & Inventory — add items, reorder stock (+20), log/resolve maintenance tickets, low-stock flags computed from each product's `reorder_level`
- Calendar — real appointment events pulled from the `appointments` table, month/week views
- Sales & Order — real revenue chart (last 6 months), top-selling equipment, approve/reject/dispatch orders
- Appointments — confirm/decline, assign a staff member

Two things are intentionally simplified, both flagged in the wireframe itself:
- **Sticky notes on the calendar** are saved in the browser's `localStorage`, not the database — per your wireframe's own note ("session-only" reminders). They're personal to whoever's browser they're added in, not shared with other staff. Say the word if you'd rather they be a real shared/database-backed feature instead.
- **"Export" / "Export Sales Report" buttons** are placeholders (no file is generated yet) — exporting to CSV/PDF is a reasonable next feature but wasn't specified in the wireframe, so I didn't build a guess at the format.

## 3. Design choices worth knowing about

- **Icons**: hand-coded inline SVGs (`admin/includes/icons.php`) — dashboard grid, staff/users, inventory/box, calendar, sales/cart, appointments/clipboard, logout, bell, etc. Zero external icon-font dependency, so nothing to install or link.
- **Color palette**: reuses your customer site's fire red / ember orange / charcoal brand exactly, just arranged for a dashboard (dark sidebar, light content area, red = active nav + primary actions, amber = pending/low-stock, green = approved/confirmed, red = rejected/out-of-stock).
- **"Active Appointments" replaces "Active Projects" / "14 Systems"**: your wireframe's dashboard number wasn't derivable from any table in the schema, so I mapped it to a real, honest number instead of inventing a "systems" concept.
- **Staff status labels**: your wireframe showed "On Site" / "In Office" per staff member — that's a real-time presence signal the schema has no way to know, so I simplified honestly to "Assigned" (has an active task) vs "Available" (does not).
- The **order fulfilment workflow** (`pending → approved/rejected → dispatched`) is a separate column (`fulfillment_status`) from the Stripe **payment** status (`pending/paid/failed`) on the same `orders` table, so this admin panel never interferes with Module 1's checkout flow — it only manages what happens *after* a payment succeeds.

## 4. Files in this zip

```
admin/
├── includes/
│   ├── admin-auth.php       session + role-gated login helpers
│   ├── icons.php            inline SVG icon set
│   ├── admin-head.php       <head> boilerplate
│   ├── admin-shell-open.php sidebar + topbar (opens the layout)
│   └── admin-shell-close.php closes the layout, loads admin.js
├── ajax/                    POST handlers for every action button/modal
│   ├── appointment-action.php
│   ├── order-action.php
│   ├── task-action.php
│   ├── staff-action.php
│   └── inventory-action.php
├── assets/css/admin.css     full design system for this module
├── assets/js/admin.js       modal open/close, filters/search, calendar rendering
├── database/module2_migration.sql
├── login.php / logout.php
├── dashboard.php
├── staff.php
├── inventory.php
├── calendar.php
├── sales.php
└── appointments.php
```

## 5. Tested

All PHP files pass `php -l` syntax linting. The full flow was tested end-to-end against a live MySQL/MariaDB database: login → dashboard stats → staff task assignment → inventory reorder → appointment confirm + staff assignment → order approve/dispatch → calendar rendering — all confirmed writing correctly to the database before this zip was built.
