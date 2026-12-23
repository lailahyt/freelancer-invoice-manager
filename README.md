# Freelancer Invoice Manager

> **Concept project.** A portfolio project built with fictional demo data. It is not a real billing product, and every name, email and amount in the demo account is made up.

A web app for freelancers to create invoices, download them as PDF, and keep track of who has paid, in one place.

![Dashboard](docs/screenshots/dashboard.png)

## The problem and the solution

Freelancers who write invoices by hand often lose track of who has paid, who has not, and which invoices are already past their due date. This is an assumed problem for the concept; it has not been tested with user interviews.

Freelancer Invoice Manager keeps clients, invoices and payment status together. The totals are calculated on the server, an invoice can be downloaded as a clean PDF with the freelancer's own business details, and the dashboard shows at a glance what is still unpaid and what is overdue.

## Features

- **Accounts:** register, log in and log out. Every user sees only their own data. A one-click demo account is available, and login attempts are rate limited.
- **Clients:** add, view, edit and delete clients. A client who already has invoices cannot be deleted.
- **Invoices:**
  - Create, edit and delete invoices, with any number of service rows (up to 50), a discount (%) and a tax (%).
  - The total is previewed live in the form, and calculated again on the server when the invoice is saved.
  - Invoice numbers are automatic per user (INV-0001, INV-0002, ...) and are never reused.
  - Filter the list by All, Unpaid, Overdue and Paid, with pagination.
- **Payment status:** mark an invoice as paid. A paid invoice is locked (it cannot be edited or deleted) until it is marked as unpaid again, with a confirmation. "Overdue" is not stored: it is calculated when the page is shown (unpaid and due before today).
- **PDF export:** a PDF with the business name, optional logo, service rows, totals and payment notes. The business details are copied onto the invoice when it is created, so changing the profile later does not change old invoices.
- **Business settings:** business name, address, payment notes and an optional logo (JPG or PNG, up to 1 MB).
- **Dashboard:** total unpaid, total overdue, income this month, and the 5 most recent invoices.
- **Interface:**
  - Responsive layout: a sidebar on desktop and a bottom menu on phones.
  - Floating alerts and a logout confirmation.
  - Subtle motion that respects the "reduce motion" setting of the system, and an animated login illustration with a pause button.

### Rules the app follows

- Calculation order: subtotal, then discount, then tax on the discounted amount, then total. Money is handled in whole cents, never as floats.
- "Total unpaid" includes the overdue invoices. "Income this month" counts invoices paid in the current month.
- The display language is English and the currency is USD.

### Not included on purpose

Payment gateways, installments or deposits, a client portal, several currencies, recurring invoices, automatic reminders, and teams or roles. Sending invoices by email, duplicating an invoice, searching, and CSV export are nice-to-have ideas that are not built yet.

## Tech stack

- PHP 8.3+ and **Laravel 13**
- **MySQL** (the tests use an in-memory SQLite database)
- **Bootstrap 5.3**, with the design tokens in `resources/css/tokens.css`
- **Vite** for CSS and JavaScript
- `laravel/ui` for login and registration, `barryvdh/laravel-dompdf` for PDF
- PHPUnit for tests

## Screenshots

Screenshots live in `docs/screenshots/` (see the list of file names in [docs/screenshots/README.md](docs/screenshots/README.md)).

| Login | Dashboard |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Invoice list | Invoice form |
|---|---|
| ![Invoices](docs/screenshots/invoices.png) | ![Invoice form](docs/screenshots/invoice-form.png) |

| Invoice details | PDF |
|---|---|
| ![Invoice details](docs/screenshots/invoice-detail.png) | ![PDF](docs/screenshots/invoice-pdf.png) |

| Clients | Business settings |
|---|---|
| ![Clients](docs/screenshots/clients.png) | ![Business settings](docs/screenshots/settings.png) |

| On a phone |
|---|
| ![Phone dashboard](docs/screenshots/mobile-dashboard.png) |

## Run it locally (Laragon, Windows)

You need PHP 8.3 or newer (with the `gd`, `mbstring`, `pdo_mysql` and `fileinfo` extensions), Composer, Node.js 20.19 or newer (or 22.12 and newer), and MySQL. Laragon provides all of them.

1. Start Laragon (**Start All**) and open its terminal.
2. Get the code and install the PHP packages:

   ```powershell
   git clone https://github.com/lailahyt/freelancer-invoice-manager.git
   cd freelancer-invoice-manager
   composer install
   ```

3. Create the environment file and the app key:

   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

4. Create an empty database. Use HeidiSQL (included in Laragon), or run:

   ```powershell
   mysql -u root -e "CREATE DATABASE invoice_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```

   The default `.env` already uses `DB_DATABASE=invoice_manager`, user `root` and an empty password, which is how Laragon is set up. Change `DB_*` in `.env` if yours differ.

5. Create the tables and the demo data, and link the storage folder (needed for logos):

   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```

6. Install and build the front end:

   ```powershell
   npm install
   npm run build
   ```

   While you work on the CSS or JavaScript, run `npm run dev` in a second terminal instead.

7. Start the app and open <http://localhost:8000>:

   ```powershell
   php artisan serve
   ```

### Demo account

On the login page, click **Try demo account**, or sign in with:

| Email | Password |
|---|---|
| `demo@example.com` | `demo12345` |

The demo account has fictional clients and invoices, with dates relative to today so there are always some overdue invoices. To reset it to its original state at any time:

```powershell
php artisan db:seed --class=DemoSeeder
```

## Run the tests

```powershell
php artisan test
```

The tests need the PHP `pdo_sqlite` extension. They cover the invoice calculation, the separation of data between users, the locking of paid invoices, validation, the PDF, and the security rules listed below.

## Security notes

- Every page after login is behind the `auth` middleware, and every action on a client or an invoice (including the PDF) goes through a Laravel policy. Queries start from the logged-in user.
- Forms are validated with Form Requests. `user_id`, the invoice number, the status and all amounts are never taken from the browser: the server decides them and calculates the totals again.
- Output is escaped with `{{ }}`, forms have CSRF tokens, and the PDF template escapes everything.
- Logos must be real JPG or PNG files up to 1 MB and are stored with a random name. SVG is refused.
- Failed logins are rate limited. The demo account has no way to change its email or password.
- `.env` is not in the repository. For an online demo, copy `.env.production.example`: it sets `APP_ENV=production` and `APP_DEBUG=false`.

## Illustration

The login illustration is drawn by hand as inline SVG for this project. It does not come from a stock library or a third party.

## Project documents

- [Product requirements](docs/PRD.md)
- [Design system](docs/DESIGN.md)
- [Motion](docs/MOTION.md)
