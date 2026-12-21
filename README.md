# ShopLite E-Commerce Management System (Simple OOP PHP)

A clean, beginner-friendly **Object-Oriented PHP E-Commerce Management System** built with **pure PHP + MySQL (PDO)** — **no Laravel, no Composer dependencies, and no heavy framework boilerplate**.

---

## 1. Quick Start

1. Configure your MySQL settings in `.env`.
2. Run migrations and seeders:
   ```bash
   php database/migrate.php
   php database/seed.php
   ```
3. Point your web server (`WAMP`, `Laragon`, or Docker/Apache) to `public/` and open it in your browser.

### Demo Accounts (after seeding)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `admin123` |
| **Customer** | `customer@example.com` | `customer123` |

---

## 2. Project Structure (Simple OOP PHP)

- **`public/index.php`** — Single entry point that loads `config/init.php` and calls `dispatch_route()`.
- **`config/`** — `init.php` (loads `.env`, registers `spl_autoload_register` for `classes/`, starts session) and `settings.php` (app + MySQL settings).
- **`classes/`** — Clean OOP PHP classes with no framework namespaces:
  - `Database`, `Auth`, `User`, `Category`, `Product`, `Cart`, `Order`, `Supplier`, `StockMovement`, `Expense`, `IncomeReport`, `Language`.
- **`includes/`** — Shared helper functions (`helpers.php`) and layout partials (`header.php`, `footer.php`, `admin_header.php`, `admin_footer.php`).
- **`pages/`** — Direct PHP page scripts for the Storefront (`home.php`, `products.php`, `cart.php`, `checkout.php`, `orders.php`, `login.php`, `register.php`, etc.) and `pages/admin/` (`dashboard.php`, `products.php`, `stock.php`, `suppliers.php`, `categories.php`, `orders.php`, `expenses.php`, `income.php`, `users.php`).
- **`lang/`** — English (`en.php`) and Khmer (`km.php`) translation dictionaries.
- **`database/`** — Schema migrations (`migrations/`) and sample seeders (`seeders/`).
- **`public/assets/`** — Responsive CSS (`style.css`, `admin.css`), vanilla JS (`app.js`), and product images.
- **`tests/`** — Automated test runner (`php tests/run.php`).

---

## 3. Running Tests

```bash
php tests/run.php
```
