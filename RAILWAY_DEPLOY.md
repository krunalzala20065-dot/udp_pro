# Deploying BizPilot on Railway (30-Day Free Trial / Production)

Your project already includes **`Dockerfile`**, **`docker/start.sh`**, **`railway.toml`**, and **`.dockerignore`** configured for Railway's PHP 8.2 + MySQL environment.

---

## Step 1: Push Your Project to GitHub
Open PowerShell in `c:\xampp\htdocs\udp`:
```powershell
git init
git add .
git commit -m "Prepare BizPilot for Railway deployment"
```
Create a new repository on **GitHub**, then push your code:
```powershell
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/bizpilot.git
git push -u origin main
```
*(Your local `.env` and local backup files are automatically excluded via `.gitignore` / `.dockerignore`.)*

---

## Step 2: Create Project & MySQL Database on Railway
1. Sign up / log in at **[railway.com](https://railway.com)** (starts with a 30-day free trial / \$5 credit, no credit card needed).
2. Click **New Project** → **Deploy from GitHub repo** → choose your **`bizpilot`** repository.
3. Click **+ New** inside the same Railway project → **Database** → **Add MySQL**.

---

## Step 3: Set Environment Variables in Railway
Open your **BizPilot** web service → **Variables** tab → add:

```env
APP_NAME=BizPilot
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:YOUR_GENERATED_KEY
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Link Railway MySQL automatically using Railway reference variables:
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
```
*(Tip: `docker/start.sh` also auto-detects Railway's `MYSQL*` and `RAILWAY_PUBLIC_DOMAIN` variables if unset, and generates `APP_KEY` if left blank — though setting `APP_KEY` explicitly keeps login sessions active across redeploys. You can generate a key locally with `php artisan key:generate --show`.)*

---

## Step 4: Add a Persistent Volume (Important for Synced Product Photos & Avatars)
To make sure uploaded **Product Photos**, **User Avatars**, and **Business Logos** are never lost across redeploys:
1. Open your **BizPilot** service in Railway → **Volumes** (or **Settings → + Add Volume**).
2. Set **Mount Path** to:
   `/app/public/uploads`

---

## Step 5: Generate Public URL & Sign In
1. Open your **BizPilot** service → **Settings → Networking → Generate Domain** (gives you `https://your-app.up.railway.app`).
2. Railway automatically builds the container, runs all database migrations (`php artisan migrate --force`), and seeds your default accounts once.
3. Open your new `https://...up.railway.app/login` URL on any phone or laptop and sign in:
   - **Admin Email:** `admin@gmail.com`
   - **Password:** `admin`
4. Open **⚙️ Settings & Backups** inside BizPilot to enter your **Gmail SMTP App Password** (use the **Use Gmail Preset** button) and your UPI QR / branding!
