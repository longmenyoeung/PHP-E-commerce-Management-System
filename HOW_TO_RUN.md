# How to Run ShopLite E-Commerce Locally (Quick Reference)

A simple step-by-step guide so you never forget how to start the project, create the database, sign in as Admin, or make a new Admin account on your Windows / WAMP machine.

---

## 1. Check Local `.env` Settings

Make sure MySQL in `.env` points to your **local WAMP MySQL** (if `.env` does not exist yet, copy `.env.example` to `.env`):

```env
APP_NAME="ShopLite E-Commerce"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost/E-commerceManagementSystem/public

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_db
DB_USERNAME=root
DB_PASSWORD=
```

> **Tip:** If you previously put Railway credentials into `.env`, comment them out with `#` before running locally, otherwise `PDO` will try to connect to Railway instead of WAMP.

---

## 2. Start MySQL & Create Database Tables + Sample Data

1. Start **WAMP** (wait until the WAMP tray icon turns green so MySQL on port `3306` is running).
2. Open PowerShell in the project folder (`c:\wamp64\www\PHP-PROGRAMING_PROJECT\E-commerceManagementSystem`) and run:

```powershell
php sql/setup.php
```

This connects using PHP `PDO`, creates the `ecommerce_db` database (if needed), executes [`sql/ecommerce.sql`](sql/ecommerce.sql), and inserts default products, categories, suppliers, expenses, and demo accounts. It is safe to run multiple times without creating duplicate data.

---

## 3. Start the Website Locally

Choose **either** option:

### Option A — Built-in PHP Server (Fastest)
In PowerShell inside the project folder:

```powershell
php -S localhost:8000 -t public
```

Open in your browser:
- **Storefront:** http://localhost:8000
- **Login Page:** http://localhost:8000/login
- **Admin Dashboard:** http://localhost:8000/admin

*(Press `Ctrl + C` in PowerShell when you want to stop the server.)*

### Option B — WAMP Apache
With WAMP running, open in your browser:
- **Storefront:** http://localhost/PHP-PROGRAMING_PROJECT/E-commerceManagementSystem/public/
- **Login Page:** http://localhost/PHP-PROGRAMING_PROJECT/E-commerceManagementSystem/public/login
- **Admin Dashboard:** http://localhost/PHP-PROGRAMING_PROJECT/E-commerceManagementSystem/public/admin

---

## 4. How to Get an Admin Account

### Option 1 — Use the Built-in Admin Account
After running `php sql/setup.php`, sign in on `/login` with:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `admin123` |
| **Customer** | `customer@example.com` | `customer123` |

Signing in as Admin redirects automatically to `/admin`.

### Option 2 — Promote Your Own Account in the Admin UI
1. Create a normal account on `/register`.
2. Sign in with `admin@example.com` / `admin123`.
3. Open **Users** (`/admin/users`).
4. Change your user's role dropdown from `Customer` to `Admin` and click **Update**.
5. Sign out and log back in with your own email.

### Option 3 — Promote Directly in phpMyAdmin / MySQL
Run this SQL on `ecommerce_db`:

```sql
UPDATE users SET role = 'admin', is_active = 1 WHERE email = 'your-email@example.com';
```

---

## 5. Useful Admin Pages

- `/admin` — Overview Dashboard & Analytics Charts (Day / Week / Month / Year)
- `/admin/products` — Add, Edit, Delete Products & Cost Prices
- `/admin/categories` — Manage Categories
- `/admin/orders` — View & Update Order / Payment Status
- `/admin/stock` — Inventory Stock Movements (Restocks, Sales, Adjustments)
- `/admin/suppliers` — Manage Suppliers
- `/admin/expenses` — Record Operating Expenses
- `/admin/income` — Exact Profit & Loss Report (Day / Week / Month / Year + CSV Export / Print)
- `/admin/users` — Manage Users & Admin Roles

---

## 6. Run Automated Tests

```powershell
php tests/run.php
```

Runs `UnitTest` (helpers, validation, payment status, EN/KM dictionary parity) and `FeatureTest` (storefront rendering, admin auth protection, transactional order + stock deduction, and IncomeReport P&L reconciliation).
