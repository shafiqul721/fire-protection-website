# Fire Protection Company Website (Diploma Capstone Project)

A team-built website for a real fire protection company in Malaysia, created as the capstone project for the Diploma in Computer Science at INTI International University and Colleges (September to December 2026).

It has two parts that share one database: a **customer website** (services, appointment booking, equipment shop with card payments, job applications) and a **staff/admin back office** (dashboard, staff and tasks, inventory, orders, appointments, careers).

> **About this repository:** this is a team project. This copy is published on my GitHub with my teammates' permission, with the full commit history kept so everyone's work stays credited. It contains **sample data only**. No real customer data, passwords or API keys are included.

## My contributions

I worked in a team of three. My commits are in the history under "Mohammad Shuvo" and my student account. I worked on:

- **First version of the customer website:** public landing page, login/register, services, appointment booking and the cart, plus the main stylesheet.
- **Appointment address section** (`assets/js/appointment-address.js`, `includes/my-address.php`): typing a postcode fills in the state and city, typing a city suggests its postcodes, and the form validates each field live. The browser and the server use the same Malaysian postcode data, so both apply the same rules.
- **Anti-bot check on login and register** (`includes/captcha.php`): a maths question whose answer is kept in the PHP session, so it is never sent to the page. Each question is single-use and expires after 15 minutes. It also has a hidden honeypot field, a minimum-answer-time check, and a 60-second lock-out after 5 wrong answers.
- **Jobs section:** the public job openings shown on the site and linked to the application page.
- **Validation and fixes:** name and email validation, login fixes for normal users, the cancel-order flow, appointment page fixes, product descriptions and admin product images, and a WhatsApp link in the footer.

**Teammates** (from the commit history):
- **Owen:** admin back office, including staff and task management, the dashboard, calendar, inventory, database migrations and job listing updates.
- **Crystal:** admin sales and orders, including the interactive sales chart, order cancellation, payment-failed handling, Stripe payment sync, notifications and CV downloads for applicants.

## Features

**Customer website**
- Landing page, services, about and contact, with a 3D fire extinguisher on the home page
- Register and login with the anti-bot check
- Appointment booking with address validation
- Equipment shop with cart, delivery fee and 6% SST, and Stripe Checkout (test mode)
- Job openings and CV upload for applicants

**Admin back office** (`/admin`)
- Role-based login for staff and admins
- Dashboard, staff management and task tracker, calendar
- Inventory and maintenance tickets
- Sales report and order handling (approve, dispatch, cancel)
- Appointment approval with staff assignment
- Careers management and applicant CVs

## Tech stack

- **Back end:** PHP (PDO), MySQL
- **Front end:** JavaScript, HTML, CSS
- **Payments:** Stripe Checkout (test mode, plain cURL calls to the REST API)
- **Tools:** Git, GitHub, XAMPP

<!-- Screenshots: add images to docs/screenshots/ and show them here, for example:
![Appointment page](docs/screenshots/appointment.png)
-->

## Run it locally (XAMPP)

1. Copy this folder into `C:\xampp\htdocs\` (folder name `KaiserAsage-prepared`, or rename it and update `SITE_URL` in `config/app.php`). Start **Apache** and **MySQL**.
2. In phpMyAdmin, import `database/schema.sql`. This creates the `kaiser_fire` database with sample products and categories.
3. Select the `kaiser_fire` database and import `admin/database/module2_migration.sql` to add the admin tables.
4. Copy `config/local.example.php` to `config/local.php` and enter your local database settings. This file is ignored by Git.
5. Optional: add your own Stripe **test** keys to `config/local.php` (`LOCAL_STRIPE_PUBLISHABLE_KEY` and `LOCAL_STRIPE_SECRET_KEY`). Test card: `4242 4242 4242 4242`, any future date, any CVC.
6. Open `http://localhost/KaiserAsage-prepared/` and the admin at `/admin/login.php`.

> **Demo accounts:** the migration creates fake staff and admin accounts for local testing only. Change or delete them, and do not deploy this project to a public server as it is.

## What I learned

- Building and validating forms in PHP and JavaScript, with the same rules on the browser and the server.
- Basic login security: password hashing, sessions, and simple anti-bot techniques.
- Working in a team with Git: branches, merges, resolving conflicts and reviewing each other's work.
- Learning PHP while building, using AI tools to help, and making sure I understood the code before using it.

## What I would improve

- Add automated tests for the validation and order logic.
- Remove the shared demo accounts and add a proper first-run admin setup.
- Improve the mobile layout and compress the large hero images.
