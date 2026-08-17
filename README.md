# Bizora — Business Management System

A complete SaaS/ERP-style business management system built with **plain PHP 8+, MySQL,
Bootstrap 5, Chart.js and vanilla JavaScript**. No frameworks, no Node.js, no Composer —
runs on any standard Apache/PHP/MySQL hosting (XAMPP, WAMP, cPanel shared hosting).

---

## ✨ Features

| Area | What you get |
|---|---|
| **Authentication** | Login/logout, hardened sessions (HttpOnly, SameSite, regeneration), bcrypt password hashing, forgot/reset password (e-mail or admin-generated link), change password |
| **Roles & permissions** | 5 built-in roles (Super Admin, Admin, Manager, Accountant, Employee) + a visual per-role permission matrix |
| **Dashboard** | Sales, purchases, expenses, income, net profit, customer/supplier/product counts, pending invoice totals, Chart.js sales & profit chart, expense doughnut, top products, recent transactions, low-stock alerts |
| **Customers & Suppliers** | Full CRUD, search/filters, balances, auto-generated codes, printable account statements |
| **Products & Inventory** | Categories, SKU/barcode, images, purchase/selling price, tax rate, min-stock alerts, stock in/out/adjustments, full movement history, automatic stock updates from sales & purchases |
| **Sales & Invoices** | Dynamic invoice builder (live totals), discount & tax per line, paid/partial/pending/cancelled statuses, printable A4 invoice, automatic stock + balance updates |
| **Payments** | Cash / bank / card / other, money in & out, automatic invoice & purchase reconciliation, full audit |
| **Purchases** | Supplier purchases with items, tax & order discount, stock auto-increase, supplier balance, cancel with stock protection |
| **Expenses** | 8 seeded categories (Rent, Salary, Electricity, …), filters, total badges |
| **Employees** | Profiles, position, department, salary, joining dates, statuses, salary-payment view |
| **Reports** | Sales, purchases, expenses, income, cash book, profit & loss, customer/supplier balances, inventory valuation, low stock — all with date filters, **CSV export and print** |
| **Notifications** | Bell dropdown with live polling (every 30 s), low-stock alerts, sale alerts, full notification center |
| **Activity logs** | Every important action with user, timestamp, IP and user agent |
| **Settings** | Company profile + logo, currency & symbol, default tax, invoice prefixes/notes/terms, language (English/Dari + RTL), default theme, timezone, date format |

---

## 🚀 Installation

### Requirements
- PHP **8.0+** (works on 8.0–8.4) with `pdo_mysql` and `fileinfo`
- MySQL 5.7+ **or** MariaDB 10.3+
- Apache (XAMPP/WAMP/cPanel). Nginx works too (PHP-FPM), `.htaccess` rules just won't apply.

### A) XAMPP / WAMP (local)
1. Copy the `bms` folder into `htdocs` → `C:\xampp\htdocs\bms`
2. Start **Apache** and **MySQL** in the XAMPP control panel
3. Open `http://localhost/phpmyadmin` → **Import** → choose `bms/database.sql` → Go
   (this creates the `bms` database, all tables and seed data)
4. Open `bms/config/config.php` and confirm the credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'bms');
   define('DB_USER', 'root');
   define('DB_PASS', '');      // XAMPP default is empty
   define('APP_URL', '');      // set '/bms' ONLY if you can't reach it at /bms paths (see note below)
   ```
5. Make sure `assets/uploads/` is writable by the web server
6. Open **http://localhost/bms/**
7. Sign in with **`admin` / `admin123`** → change the password immediately (Profile → Change password)

> **Note on APP_URL / links:** The app generates URLs relative to the configured base. The default
> empty value works when the app is served from the web root *or* from a sub-folder directly by Apache,
> because Apache resolves paths relative to the document root/`/bms` prefix automatically.
> If your menu links 404 on XAMPP, set `define('APP_URL', '/bms');`.

### B) cPanel / shared hosting
1. **MySQL® Database Wizard** → create database + user, grant ALL privileges
2. Upload the `bms` folder (ZIP → extract) to `public_html/` (or a sub-folder)
3. **phpMyAdmin** → select your new database → **Import** → `database.sql`
4. Edit `config/config.php` with the cPanel DB name/user/password (note the usual prefixes like `cpaneluser_bms`)
5. Set `APP_URL` to `''` (web root) or e.g. `/bms` (sub-folder)
6. Visit your domain, sign in, change the password
7. Switch `APP_ENV` to `'production'` in `config/config.php`

### Environment modes
| `APP_ENV` | Behaviour |
|---|---|
| `'local'` (default) | Detailed errors, forgot-password reset links shown on screen when mail() is unavailable |
| `'production'` | Errors hidden, reset links routed to admins if mail() fails — **use this on any public server** |

---

## 🔐 Security checklist

- ✅ PDO prepared statements everywhere (emulation disabled)
- ✅ `password_hash()` / `password_verify()` (bcrypt), automatic rehash on algorithm upgrades
- ✅ CSRF tokens on every form, verified server-side
- ✅ Output escaping via `e()` on all user data
- ✅ Session hardening: HttpOnly + SameSite=Lax cookies, ID regeneration on login, 8 h idle timeout
- ✅ Server-side validation of every write (totals always recomputed from DB prices/stock — client totals are never trusted)
- ✅ Stock row locking (`FOR UPDATE`) during sales to prevent race-condition overselling
- ✅ Permission check on every page and every action endpoint
- ✅ Login throttling, generic forgot-password responses (no user enumeration)
- ✅ `.htaccess` blocks for `config/`, `includes/`, SQL/markdown files and uploaded files
- ✅ Secure upload validation (MIME sniffing, size cap, random file names, no execution)

---

## 🗂 Project structure

```
bms/
├── config/            # config.php (edit this), database.php (PDO)
├── includes/          # auth guard, helpers, translation, layout (header/sidebar/footer)
├── api/               # JSON endpoints: charts, notifications
├── dashboard/         # KPI cards, charts, alerts
├── customers/  suppliers/  employees/   # CRUD + statements/profiles
├── products/          # products + categories
├── inventory/         # stock levels, adjustments, movement history
├── sales/             # list + invoice builder + transactional save
├── invoices/          # list, view, print, cancel
├── payments/          # cash book, record/delete payments
├── purchases/         # list, create, view, cancel
├── expenses/          # expenses + categories
├── reports/           # 10 reports, date filters, CSV & print
├── users/             # users, role permission matrix, activity logs
├── settings/          # company, currency/tax, invoice, system tabs
├── assets/            # css/js + uploads/
├── database.sql       # full schema + seed data (import first!)
└── README.md
```

## Default login

| Username | Password | Role |
|---|---|---|
| `admin` | `admin123` | Super Admin |

The seed password is transparently upgraded to a bcrypt hash on first login.
Create additional users under **Users** and assign them roles; customise each role's
permissions under **Users → Roles & Permissions** (Super Admin only).
