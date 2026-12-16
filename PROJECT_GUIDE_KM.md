# មគ្គុទ្ទេសក៍ពន្យល់អំពីគម្រោង ShopLite E-Commerce Management System (ជាភាសាខ្មែរ)

ឯកសារនេះពន្យល់លម្អិតអំពីរចនាសម្ព័ន្ធ របៀបដំណើរការ ប្រព័ន្ធមូលដ្ឋានទិន្នន័យ (Database) មុខងារហាង (Storefront) ផ្ទាំងគ្រប់គ្រង (Admin Panel) របាយការណ៍ចំណូល-ចំណេញ និងប្រព័ន្ធពហុភាសា (ខ្មែរ/អង់គ្លេស) របស់គម្រោង **ShopLite E-Commerce Management System**។

---

## ១. ទិដ្ឋភាពទូទៅនៃគម្រោង

គម្រោងនេះត្រូវបានបង្កើតឡើងដោយប្រើ **Object-Oriented PHP (គ្មាន Framework)** តាមរចនាបថ **MVC (Model – View – Controller)** និងភ្ជាប់ជាមួយ **MySQL (PDO Prepared Statements)** ដើម្បីធានាសុវត្ថិភាពពី SQL Injection, XSS និង CSRF។

### បច្ចេកវិទ្យា និងគោលការណ៍សុវត្ថិភាព
- **Router ផ្ទាល់ខ្លួន (`app/Core/Router.php`)**: បម្លែង URL ដូចជា `/products/{slug}` ឬ `/admin/orders/{id}` ទៅកាន់ Controller និង Method ដែលត្រូវគ្នា។
- **PDO Prepared Statements (`app/Core/Database.php`)**: ការពារទិន្នន័យពីការវាយប្រហារ SQL Injection។
- **CSRF Protection (`csrf_field()`, `checkCsrf()`)**: គ្រប់ Form ទាំងអស់មាន `_token` ការពារការផ្ញើសំណើក្លែងក្លាយពីខាងក្រៅ។
- **XSS Protection (`e()`)**: បម្លែងតួអក្សរពិសេស HTML មុនពេលបង្ហាញលើ View។
- **Password Hashing**: ប្រើ `password_hash()` និង `password_verify()` សម្រាប់ពាក្យសម្ងាត់អ្នកប្រើប្រាស់។
- **Database Transactions (`Database::beginTransaction()`)**: ប្រើពេលធ្វើ Checkout និងកត់ត្រាចលនាស្តុក ដើម្បីធានាថាប្រតិបត្តិការជោគជ័យទាំងអស់ ឬត្រឡប់ក្រោយវិញ (Rollback) ប្រសិនបើមានបញ្ហា។

---

## ២. លំហូរដំណើរការរបស់កម្មវិធី (Request Lifecycle)

រាល់ពេលអ្នកប្រើប្រាស់បើកគេហទំព័រ ដំណើរការឆ្លងកាត់តាមលំដាប់ដូចខាងក្រោម៖

1. **`public/index.php`**: ជាចំណុចចាប់ផ្តើមតែមួយគត់ (Front Controller) សម្រាប់គ្រប់ HTTP Request។
2. **`bootstrap/app.php`**: ផ្ទុក Autoloader, អានការកំណត់ពី `.env`, ចាប់ផ្តើម PHP Session និងកំណត់ការបង្ហាញកំហុស (Debug mode)។
3. **`routes/web.php`**: ផ្គូផ្គងផ្លូវ URL ទៅកាន់ Controller និងអនុវត្ត Middleware៖
   - `GuestMiddleware`: អនុញ្ញាតតែអ្នកមិនទាន់ចូលគណនី (`/login`, `/register`)។
   - `AuthMiddleware`: តម្រូវឱ្យចូលគណនីជាមុន (`/checkout`, `/orders`, `/logout`)។
   - `AdminMiddleware`: តម្រូវឱ្យមាន `role = 'admin'` (`/admin/*`)។
4. **Controller & Service**: ទទួលទិន្នន័យពី `Request`, ផ្ទៀងផ្ទាត់តាម `Validators/`, ដំណើរការ Logic ក្នុង `Services/`, ទាញទិន្នន័យពី `Models/`។
5. **View & Layout**: បង្ហាញទំព័រ HTML តាមរយៈ `resources/views/layouts/app.php` (សម្រាប់អតិថិជន) ឬ `resources/views/layouts/admin.php` (សម្រាប់អ្នកគ្រប់គ្រង)។

---

## ៣. រចនាសម្ព័ន្ធថតឯកសារ (Folder Structure)

- **`app/Core/`**: ម៉ាស៊ីន MVC (`Router`, `Controller`, `Database`, `Request`, `Response`)
- **`app/Controllers/`**: គ្រប់គ្រងទំព័រ Storefront (`HomeController`, `ProductController`, `CategoryController`, `CartController`, `OrderController`, `AuthController`, `LocaleController`)
- **`app/Controllers/Admin/`**: គ្រប់គ្រងផ្ទាំង Admin (`DashboardController`, `ProductController`, `StockController`, `SupplierController`, `CategoryController`, `OrderController`, `ExpenseController`, `IncomeController`, `UserController`)
- **`app/Models/`**: ទំនាក់ទំនងជាមួយតារាង MySQL (`User`, `Category`, `Product`, `Cart`, `CartItem`, `Order`, `OrderItem`, `Supplier`, `StockMovement`, `Expense`)
- **`app/Services/`**: Logic អាជីវកម្ម (`AuthService`, `CartService`, `OrderService`, `PaymentService`, `ProductService`, `StockService`, `IncomeReportService`)
- **`app/Validators/`**: ផ្ទៀងផ្ទាត់ទិន្នន័យ Form (`AuthValidator`, `ProductValidator`)
- **`app/Middleware/`**: ការពារផ្លូវ URL (`AuthMiddleware`, `GuestMiddleware`, `AdminMiddleware`)
- **`app/Helpers/`**: អនុគមន៍ជំនួយ (`url()`, `asset()`, `e()`, `money()`, `__()`, `e__()`, `current_locale()`, `status_badge_class()`, `translate_status()`)
- **`database/migrations/` & `database/seeders/`**: បង្កើតតារាង និងបញ្ចូលទិន្នន័យគំរូ
- **`resources/lang/`**: វចនានុក្រមពហុភាសា (`en.php` និង `km.php`)
- **`resources/views/`**: ទម្រង់ HTML សម្រាប់ Storefront និង Admin
- **`public/assets/`**: ឯកសារ CSS (`style.css`, `admin.css`), JavaScript (`app.js`), និងរូបភាពទំនិញ
- **`tests/`**: តេស្តស្វ័យប្រវត្តិ (`php tests/run.php`)

---

## ៤. រចនាសម្ព័ន្ធមូលដ្ឋានទិន្នន័យ (Database Tables)

គម្រោងមាន Migration ចំនួន ១១ ឯកសារក្នុង `database/migrations/`៖

1. **`users`**: រក្សាទុកអ្នកប្រើប្រាស់ (`role`: `admin` ឬ `customer`, `is_active`: បើក/បិទគណនី)។
2. **`categories`**: ប្រភេទទំនិញ (`name`, `slug`, `description`)។
3. **`products`**: ទំនិញ (`category_id`, `name`, `slug`, `sku`, `price`, `cost_price`, `stock`, `image`, `is_featured`, `is_active`)។
4. **`carts` & `cart_items`**: កន្ត្រកទំនិញសម្រាប់ទាំង Guest (តាម `session_id`) និងអ្នកចូលគណនី (តាម `user_id`)។
5. **`orders` & `order_items`**: ការបញ្ជាទិញ និងបញ្ជីទំនិញក្នុងការបញ្ជាទិញនីមួយៗ ដោយរក្សាទុកតម្លៃលក់ (`unit_price`) និងតម្លៃដើម (`unit_cost`) នៅពេលបញ្ជាទិញ។
6. **`suppliers`**: បញ្ជីអ្នកផ្គត់ផ្គង់ទំនិញ (`name`, `contact_name`, `email`, `phone`, `address`, `is_active`)។
7. **`stock_movements`**: កំណត់ត្រាចលនាស្តុកទាំងអស់ (`purchase`, `sale`, `adjustment_in`, `adjustment_out`, `return_in`) រួមទាំងចំនួនមុន និងក្រោយ (`quantity_before` → `quantity_after`)។
8. **`expenses`**: ចំណាយប្រតិបត្តិការប្រចាំថ្ងៃ (`category`, `title`, `amount`, `expense_date`, `supplier_id`, `reference`)។

---

## ៥. មុខងារផ្នែកអតិថិជន (Storefront)

- **ទំព័រដើម (`/`)**: បង្ហាញ Banner, ប្រភេទទំនិញ និងទំនិញពេញនិយម (Featured Products)។
- **បញ្ជីទំនិញ និងស្វែងរក (`/products`, `/categories/{slug}`)**: ស្វែងរកតាមពាក្យគន្លឹះ និងត្រងតាមប្រភេទទំនិញ។
- **ព័ត៌មានលម្អិតទំនិញ (`/products/{slug}`)**: បង្ហាញ SKU, តម្លៃ, ចំនួនស្តុកនៅសល់, ទំនិញពាក់ព័ន្ធ និងប៊ូតុងដាក់ចូលកន្ត្រក។
- **កន្ត្រកទំនិញ (`/cart`)**: បន្ថែម កែប្រែចំនួន លុបទំនិញ ឬសម្អាតកន្ត្រក ដោយគណនា **Subtotal, Tax (8%), Shipping ($9.99 ឬ ឥតគិតថ្លៃលើស $100)**។ ពេល Guest ចូលគណនី កន្ត្រករបស់ Guest ត្រូវបានបញ្ចូលរួម (Merge) ដោយស្វ័យប្រវត្តិទៅក្នុងគណនី។
- **ទូទាត់ប្រាក់ និងតាមដានការបញ្ជាទិញ (`/checkout`, `/orders`)**: គាំទ្រវិធីទូទាត់ ៣ គឺ Cash on Delivery (`cod`), Credit/Debit Card (`card`), និង Bank Transfer (`bank_transfer`)។ ពេលបញ្ជាទិញជោគជ័យ `OrderService` នឹងកាត់ស្តុក ថតតម្លៃដើម `unit_cost` និងកត់ត្រា `sale` ក្នុង `stock_movements` ដោយស្វ័យប្រវត្តិ។

---

## ៦. មុខងារផ្ទាំងគ្រប់គ្រង (Admin Panel)

ចូលតាមរយៈ `/login` ដោយប្រើគណនី Admin នោះប្រព័ន្ធនឹងបញ្ជូនទៅ `/admin` ដោយស្វ័យប្រវត្តិ៖

- **ផ្ទាំងទិដ្ឋភាព (`/admin`)**:
  - បង្ហាញ KPI សរុប (ចំណូលសរុប, ចំនួនការបញ្ជាទិញ, ទំនិញ, អ្នកប្រើប្រាស់)។
  - ក្រាហ្វ **Sales & Cart Activity** ដែលអាចប្តូរមើលតាម **ថ្ងៃ (Day), សប្តាហ៍ (Week), ខែ (Month), និង ឆ្នាំ (Year)** រវាង **Orders & Carts** និង **Revenue**។
  - តារាងការបញ្ជាទិញថ្មីៗ និងការជូនដំណឹងទំនិញជិតអស់ស្តុក (Low Stock Alerts)។
- **គ្រប់គ្រងទំនិញ (`/admin/products`)**: បង្កើត កែប្រែ លុប បញ្ចូលរូបភាព កំណត់ `Selling Price` និង `Unit Cost Price`។ ការបង្កើតឬកែស្តុកត្រូវបានកត់ត្រាក្នុង `stock_movements` ដោយស្វ័យប្រវត្តិ។
- **ចលនាស្តុក (`/admin/stock`)**: កត់ត្រាការទិញចូលពីអ្នកផ្គត់ផ្គង់ (`purchase`), បន្ថែមស្តុក (`adjustment_in`), ដកស្តុក/ខូចខាត (`adjustment_out`), និងទំនិញត្រឡប់ (`return_in`) ព្រមទាំងមើលប្រវត្តិចលនាស្តុក និងតម្លៃទិញស្តុកសរុប (Supplier Purchase Value)។
- **អ្នកផ្គត់ផ្គង់ (`/admin/suppliers`)**: គ្រប់គ្រងព័ត៌មានអ្នកផ្គត់ផ្គង់ និងមើលចំនួនទំនិញ/ទឹកប្រាក់ដែលបានទិញពីអ្នកផ្គត់ផ្គង់នីមួយៗ។
- **ចំណាយ (`/admin/expenses`)**: កត់ត្រាចំណាយប្រតិបត្តិការដូចជា ថ្លៃវេចខ្ចប់ ផ្សព្វផ្សាយ ជួល ទឹកភ្លើង ប្រាក់ខែ និង Hosting។
- **របាយការណ៍ចំណូល និងប្រាក់ចំណេញ (`/admin/income`)**:
  - ត្រងតាម **ថ្ងៃនេះ, ៧ ថ្ងៃចុងក្រោយ, ៣០ ថ្ងៃចុងក្រោយ, ឆ្នាំនេះ, ពេលវេលាទាំងអស់** ឬ **កាលបរិច្ឆេទកំណត់ផ្ទាល់ (From–To)**, ស្ថានភាពទូទាត់ និងវិធីសាស្ត្រទូទាត់។
  - គណនារបាយការណ៍ប្រាក់ចំណេញ និងខាតបង់ (P&L) យ៉ាងត្រឹមត្រូវ៖
    - $\text{Gross Profit} = \text{Product Sales (Subtotal)} - \text{COGS}$
    - $\text{Exact Net Profit} = \text{Gross Profit} + \text{Shipping Collected} - \text{Operating Expenses}$
  - អាចប្តូរតារាងបំបែកតាម **រាល់ថ្ងៃ (Every Day), រាល់សប្តាហ៍ (Every Week), រាល់ខែ (Every Month), រាល់ឆ្នាំ (Every Year)** ព្រមទាំង **Export CSV** និង **Print Report**។
- **ការបញ្ជាទិញ (`/admin/orders`), ប្រភេទទំនិញ (`/admin/categories`), និង អ្នកប្រើប្រាស់ (`/admin/users`)**: គ្រប់គ្រងស្ថានភាពការបញ្ជាទិញ/ទូទាត់ ប្រភេទទំនិញ និងតួនាទីអ្នកប្រើប្រាស់។

---

## ៧. ប្រព័ន្ធពហុភាសា (i18n: ខ្មែរ / អង់គ្លេស) និង Responsive UI

- **ប្តូរភាសា (`/lang/en` និង `/lang/km`)**: មានប៊ូតុង `EN | ខ្មែរ` នៅលើ Header ទាំង Storefront និង Admin Topbar ដោយរក្សាទុកជម្រើសក្នុង Session និង Cookie។
- **ពុម្ពអក្សរ (Typography)**:
  - ភាសាអង់គ្លេស (`lang-en`): ប្រើ **Times New Roman**
  - ភាសាខ្មែរ (`lang-km`): ប្រើ **Khmer OS Siemreap**
- **Responsive Design**: រចនាឱ្យបង្ហាញបានរលូនលើគ្រប់ទំហំអេក្រង់ (ទូរស័ព្ទដៃ ថេប្លេត និងកុំព្យូទ័រ) ដោយមាន Mobile Navigation Drawer, Admin Slide-in Sidebar, និង `.table-wrap` សម្រាប់អូសមើលតារាងលើទូរស័ព្ទ។

---

## ៨. របៀបដំឡើង និងដំណើរការគម្រោង

1. កំណត់ការភ្ជាប់ MySQL ក្នុងឯកសារ `.env` (ឬប្រើលំនាំដើម Local)។
2. បើក Terminal ក្នុងថតគម្រោង ហើយដំណើរការ Migration និង Seeder៖
   ```bash
   php database/migrate.php
   php database/seed.php
   ```
3. គណនីសាកល្បងលំនាំដើម (បន្ទាប់ពី Seed)៖
   - **Admin**: `admin@example.com` / `admin123`
   - **Customer**: `customer@example.com` / `customer123`
4. ដំណើរការតេស្តស្វ័យប្រវត្តិ៖
   ```bash
   php tests/run.php
   ```
