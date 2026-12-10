# BIZPILOT — AI-Powered Business Operations & Automation Platform

BizPilot is a production-ready Laravel 12 + MySQL multi-business operations platform featuring CRM, Sales & Purchase Management, Smart Billing with PDF Invoices, Inventory & Stock Auditing, Income/Expense/Payment Finance, Hindi/English AI Assistant with action confirmation, 4 Specialized AI Agents (Sales, Finance, CRM, Inventory), AI Smart Data Entry & Business Analysis, Automated Workflows, Notifications Center, Role & Permission Management, Super Admin Panel, and Dark/Light Mode.

---

## Key Modules Implemented

1. **Authentication & Account Recovery:** Admin/Team Login & Registration, Separate Customer/User Portal Login & Registration, Forgot Password & Token Reset Password.
2. **Multi-Business Workspaces & Settings:** Create and switch between multiple isolated business entities (`business_id` data isolation across modules), currency (`INR / ₹`), GST/Tax defaults, and invoice branding.
3. **Live Dashboard & Analytics:** Real-time Revenue, Income, Expenses, Receivables, Purchases, 6-month Revenue vs. Expense charts, and Invoice Health charts.
4. **Customer Management (CRM):** CRUD, customer segments (`vip`, `enterprise`, `regular`, `lead`), credit limits, search/filter/sorting, and 360° customer history.
5. **Product & Service Management + Inventory:** Physical products & services (`type = product|service`), SKU tracking, cost/selling margins, low-stock alerts, stock adjustments, and movement audit trails.
6. **Sales, Quotations & Purchase Management:** Multi-line Sales Orders (auto stock deduction & restore on cancel), Quotations (1-click convert to Sale), and Suppliers & Purchase Orders (auto stock replenishment on receipt & auto expense logging).
7. **Smart Billing & PDF Invoices:** Auto tax/discount calculations, payment status syncing, print view, and standards-compliant downloadable PDF invoices (`application/pdf`).
8. **Income, Expenses & Payment Management:** Customer invoice payments, direct business income ledger, categorized operating expenses, and category breakdown.
9. **AI Chat Assistant (Hindi & English) + Confirmation Gate:** Understands English and Hindi/Hinglish commands (`kam stock batao`, `baki invoice dikhao`, `munafa batao`, `naya customer ...`, `kharcha likho ...`). All mutating AI actions stage a confirmation card and require explicit user confirmation before writing to MySQL.
10. **4 Specialized AI Agents + AI Smart Data Entry & Business Analysis:** Sales, Finance, CRM, and Inventory AI Agents, unstructured text extraction with preview-before-save, and live Business Health Score (0–100) with recommendations.
11. **Automation Engine:** Automated rules for Low Stock Watchdog, Overdue Invoice Escalation, Payment Reminders, Auto-VIP Upgrade, Dormant Customer Detection, and Daily Digest (`php artisan bizpilot:automate`).
12. **Reports (PDF, Excel, CSV) & Import/Export:** Date-range financial reports exported as PDF, `.xlsx`, or `.csv`, plus bulk Excel/CSV import/export with sample templates.
13. **Notifications Center, RBAC, Super Admin & Audit Logs:** Persistent Notifications Center, dynamic Roles & Permissions Matrix, Super Admin cross-business console, exportable Audit Logs, and Dark/Light theme toggle.

---

## Requirements

- **PHP:** 8.2+ (with `pdo_mysql`, `mbstring`, `openssl`, `zip`, `xml`, `fileinfo`, `gd`)
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (XAMPP compatible)
- **Composer:** 2.x

---

## Local Installation (XAMPP / Windows / Linux)

1. **Clone / Place Project & Install Dependencies**
   ```bash
   composer install
   ```

2. **Configure Environment (`.env`)**
   Copy `.env.example` to `.env` if not present, generate app key, and configure MySQL:
   ```env
   APP_NAME="BizPilot"
   APP_ENV=local
   APP_URL=http://localhost

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bizpilot
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. **Configure Optional External AI API (`.env`)**
   BizPilot works out-of-the-box with its built-in Hindi/English operations engine (`AI_PROVIDER=local`). To enable an external LLM provider for open-ended queries, configure:
   ```env
   AI_PROVIDER=openai        # options: local, openai, gemini
   AI_API_KEY=your_api_key_here
   AI_MODEL=gpt-4o-mini      # or gemini-2.0-flash for gemini
   AI_BASE_URL=https://api.openai.com/v1
   ```
   > **Note:** If `AI_API_KEY` is blank or `AI_PROVIDER=local`, BizPilot automatically uses the built-in local Hindi/English AI engine with live MySQL data.

4. **Create MySQL Database, Run Migrations & Seed Demo Data**
   ```sql
   CREATE DATABASE bizpilot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```

5. **Run the Application**
   ```bash
   php artisan serve
   ```
   Or access via XAMPP Apache at `http://localhost/udp/public`.

---

## Default Seeded Credentials

- **Super Admin / Operations Admin (`/login`):** `admin@gmail.com` / `admin`
- **Manager (`/login`):** `manager@bizpilot.io` / `Password@123`
- **Staff (`/login`):** `staff@bizpilot.io` / `Password@123`
- **User / Client Storefront Portal:** `/portal` or `/user/login`

---

## Automated Tasks & Testing

- **Run Automation Engine Manually:**
  ```bash
  php artisan bizpilot:automate
  ```
- **Schedule Cron (Production):**
  ```cron
  * * * * * cd /path/to/bizpilot && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Run Automated Test Suite:**
  ```bash
  php artisan test
  ```

---

## Production Deployment Checklist

1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
2. Configure production SMTP credentials (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`) for Forgot Password emails.
3. Point web server document root (Nginx / Apache) to `/public`.
4. Run optimizations:
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Ensure `storage/` and `bootstrap/cache/` are writable by the web server user and configure a supervisor/cron worker for `php artisan schedule:run`.
