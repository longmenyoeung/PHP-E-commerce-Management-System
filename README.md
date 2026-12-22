# ShopLite E-Commerce Management System (Simple OOP PHP + PDO)

A clean, traditional **Object-Oriented PHP E-Commerce Management System** built with **pure PHP + raw SQL via PDO (MySQL)** — **no Laravel, no migrations framework, no Composer, and no external framework dependencies**.

---

## 1. Quick Start

1. Configure your MySQL connection settings in `.env` (or environment variables).
   *(See [HOW_TO_RUN.md](HOW_TO_RUN.md) for a complete local WAMP / PHP server cheat-sheet and Admin setup guide.)*
2. Create the database tables and sample data using standard SQL + PHP PDO:
   - Either import [`sql/ecommerce.sql`](sql/ecommerce.sql) in phpMyAdmin / MySQL CLI and run:
     ```bash
     php sql/setup.php
     ```
   - Or just run `php sql/setup.php`, which executes [`sql/ecommerce.sql`](sql/ecommerce.sql) via PDO and inserts initial sample products, categories, suppliers, expenses, and accounts.
3. Point your web server (`WAMP`, `Laragon`, or Docker/Apache) to `public/` and open it in your browser.

### Demo Accounts (after `php sql/setup.php`)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `admin123` |
| **Customer** | `customer@example.com` | `customer123` |

---

## 2. Project Structure (Traditional PHP + PDO)

- **`public/index.php`** — Single entry point that loads [`config/config.php`](config/config.php), [`includes/helpers.php`](includes/helpers.php), and [`includes/router.php`](includes/router.php), then calls `routeRequest()`.
- **`config/config.php`** — Plain PHP constants (`APP_NAME`, `TAX_RATE`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, ...), `spl_autoload_register` for `classes/*.php`, and session startup.
- **`sql/`** — Plain MySQL schema ([`sql/ecommerce.sql`](sql/ecommerce.sql)) and PDO database initializer ([`sql/setup.php`](sql/setup.php)).
- **`classes/`** — Clean OOP PHP classes using raw SQL prepared statements via `PDO` (`Database::connect()`):
  - `Database`, `Auth`, `User`, `Category`, `Product`, `Cart`, `Order`, `Supplier`, `StockMovement`, `Expense`, `IncomeReport`, `Language`.
- **`includes/`** — Plain PHP helper functions (`helpers.php`), `switch ($path)` router (`router.php`), and HTML layout headers/footers (`header.php`, `footer.php`, `admin_header.php`, `admin_footer.php`).
- **`pages/`** — Direct PHP page scripts for the Storefront (`home.php`, `products.php`, `cart.php`, `checkout.php`, `orders.php`, `login.php`, `register.php`, etc.) and `pages/admin/` (`dashboard.php`, `products.php`, `stock.php`, `suppliers.php`, `categories.php`, `orders.php`, `expenses.php`, `income.php`, `users.php`).
- **`lang/`** — English (`en.php`) and Khmer (`km.php`) translation dictionaries.
- **`public/assets/`** — Responsive CSS (`style.css`, `admin.css`), vanilla JS (`app.js`), and product images.
- **`tests/`** — Automated test runner (`php tests/run.php`).

---

## 3. Running Tests

```bash
php tests/run.php
```
