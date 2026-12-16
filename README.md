# ShopLite E-Commerce Management System (Beginner-Friendly PHP + Laragon)

An easy-to-understand, object-oriented **PHP E-Commerce Management System** built **without Laravel or any heavy framework** — written specifically for developers who just finished learning PHP basics and are using **Laragon**.

---

## 1. Quick Start on Laragon

1. **Start Laragon** and click **Start All** (Apache + MySQL).
2. Open Laragon's **Terminal** inside `c:\laragon\www\E-commerceManagementSystem`:
   ```bash
   composer dump-autoload
   php database/migrate.php
   php database/seed.php
   ```
3. **Open in your browser**:
   - Point Laragon's DocumentRoot to `c:\laragon\www\E-commerceManagementSystem\public` (or visit `http://localhost/E-commerceManagementSystem/public/` if Apache serves `C:\laragon\www`).

### Demo Login Accounts
| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `admin123` |
| **Customer** | `customer@example.com` | `customer123` |

---

## 2. Beginner's Guide: Which Files to Read First

If you just finished your first PHP course, read these **6 files in order** — everything else follows the exact same pattern:

1. **[public/index.php](public/index.php)** — Every page visit starts here (just 15 lines).
2. **[routes/web.php](routes/web.php)** — Maps URLs like `/products` or `/cart/add` to a Controller.
3. **[app/Core/Router.php](app/Core/Router.php)** — Splits the URL by `/` and matches segments like `{slug}`.
4. **[app/Controllers/ProductController.php](app/Controllers/ProductController.php)** — Reads the URL, asks the Model for products, and loads a View.
5. **[app/Models/Product.php](app/Models/Product.php)** — Runs MySQL `SELECT / INSERT / UPDATE / DELETE` using PDO `?` placeholders.
6. **[resources/views/products/index.php](resources/views/products/index.php)** — Plain HTML + PHP `foreach` loop to display products.

---

## 3. Key PHP Concepts Used in This Project

- **`namespace` & `use`:** Organizes classes into folders (`App\Controllers`, `App\Models`) so class names never clash.
- **`public` vs `private`:** `public` functions can be called from outside the class; `private` helper functions are only used inside that class.
- **`$this->...` vs `ClassName::...`:** `$this` refers to an object (`new CartService()`); `::` calls a `static` method directly on a Model (`Product::find(1)`).
- **`PDO` Prepared Statements (`?`):** Used in `app/Core/Database.php` so user inputs can never break your SQL queries (prevents SQL injection).
- **`e($text)` (`htmlspecialchars`):** Used in views so user text cannot inject `<script>` tags (prevents XSS).
- **`csrf_field()`:** Adds a secret hidden `_token` to every `<form>` so fake external forms are blocked.
- **`$_SESSION` & `flash()`:** Remembers who is logged in and displays one-time green/red alert banners.

---

## 4. Folder Guide

- **`app/Core/`** — Mini MVC engine (`Router`, `Database`, `Request`, `Response`, `Controller`).
- **`app/Controllers/`** — Storefront pages (`Home`, `Product`, `Category`, `Cart`, `Order`, `Auth`) and `Admin/` pages.
- **`app/Models/`** — Database tables (`User`, `Category`, `Product`, `Cart`, `CartItem`, `Order`, `OrderItem`).
- **`app/Services/`** — Business rules (`AuthService`, `ProductService`, `CartService`, `OrderService`, `PaymentService`).
- **`app/Middleware/`** — Page guards (`AuthMiddleware`, `GuestMiddleware`, `AdminMiddleware`).
- **`app/Validators/`** — Form and file upload checks (`AuthValidator`, `ProductValidator`).
- **`app/Helpers/`** — Shortcut functions (`url()`, `asset()`, `e()`, `money()`, `csrf_field()`, `flash()`).
- **`config/` & `.env`** — App and MySQL settings (pre-configured for Laragon defaults).
- **`database/migrations/` & `seeders/`** — Table definitions and sample data.
- **`public/`** — Only folder exposed to the browser (`index.php`, `.htaccess`, CSS/JS/images, uploads).
- **`resources/views/`** — HTML templates for Storefront and Admin.
- **`tests/`** — Unit and Feature tests (`php tests/run.php`).

---

## 5. Running Tests

```bash
php tests/run.php
```
