# Lawsubel Enterprise Website — Deployment & Administrator Guide

## 1. Project Overview

This is the official website and content-management system for **Lawsubel Enterprise**, a business based in Sampa, Bono Region, Ghana, providing professional borehole drilling services and quality provisions.

The site is a lightweight PHP/MySQL CMS built from scratch. It has no Composer or npm dependencies, so deployment is a file upload plus a database import.

### Technology Stack

| Component   | Technology |
|-------------|------------|
| Backend     | PHP 8.1+ |
| Database    | MySQL 5.7+ or MariaDB 10.3+ |
| Web Server  | Apache 2.4+ with `mod_rewrite` |
| Frontend    | HTML5, CSS3, vanilla JavaScript (ES6+) |
| Fonts/Icons | Google Fonts (Poppins) and Font Awesome 6 via CDN |

---

## 2. Requirements

- PHP 8.1 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache with `mod_rewrite` enabled
- PHP extensions: `pdo`, `pdo_mysql`, `fileinfo`, `mbstring`
- Write access to `uploads/` and its subdirectories
- Outbound email support if you want contact-form notifications

For local development, XAMPP with PHP 8.2 and MySQL/MariaDB works out of the box.

---

## 3. Project Structure

```
lawsubel/
├── .htaccess                 Apache rewrites, security headers, caching
├── index.php                 Homepage
├── about.php                 About page
├── services.php              Services listing
├── service-detail.php        Individual service page
├── products.php              Products listing with category filter
├── provisions.php            Dedicated Provisions Store (prices, units, categories)
├── product-detail.php        Individual product page
├── gallery.php               Gallery with lightbox
├── contact.php               Contact form
├── faq.php                   FAQ accordion
├── privacy-policy.php        Privacy policy
├── terms.php                 Terms and conditions
├── 404.php                   Custom 404 page
├── sitemap.xml.php           Dynamic XML sitemap
├── robots.txt.php            Dynamic robots.txt
├── config/
│   ├── config.php            Application defaults and environment loading
│   ├── config.local.php.example  Deployment configuration template
│   └── database.php          PDO singleton connection
├── includes/
│   ├── auth.php              Session/login helpers
│   ├── functions.php         URL, settings, upload and formatting helpers
│   ├── flash.php             Flash message helpers
│   ├── csrf.php              CSRF token generation and verification
│   └── mailer.php            Safe email wrapper
├── models/                   One model class per database table
├── templates/                Public header, footer, navigation, WhatsApp button
├── admin/                    Password-protected CMS
│   ├── login.php
│   ├── change-password.php   Forced first-login password change
│   ├── provisions.php        Provisions Store product manager
│   └── includes/             Admin header, footer and auth guard
├── assets/
│   ├── css/style.css         Public stylesheet
│   ├── css/admin.css         Admin stylesheet
│   ├── js/main.js            Public JavaScript
│   ├── js/admin.js           Admin JavaScript
│   └── images/               Brand logo, light logo and favicon (SVG)
├── uploads/                  Admin-uploaded images (products, services, gallery, logo)
├── database/
│   ├── schema.sql            Complete schema plus seed data
│   └── migrations/           Incremental SQL for existing installations
└── docs/README.md            This guide
```

---

## 4. Installation

### Step 1 — Create the database

Log into MySQL, or use cPanel → phpMyAdmin:

```sql
CREATE DATABASE lawsubel_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lawsubel_user'@'localhost' IDENTIFIED BY 'your_strong_password';
GRANT ALL PRIVILEGES ON lawsubel_db.* TO 'lawsubel_user'@'localhost';
FLUSH PRIVILEGES;
```

### Step 2 — Import the schema

```bash
mysql -u lawsubel_user -p lawsubel_db < database/schema.sql
```

Or in cPanel phpMyAdmin: select the database → **Import** → choose `database/schema.sql`.

Fresh installs already include every current column and the correct seed settings.

### Step 3 — Configure the application

Copy the example configuration and fill in the real values:

```bash
cp config/config.local.php.example config/config.local.php
```

Edit `config/config.local.php`:

```php
<?php
// Database
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'lawsubel_db');
define('DB_USER', 'lawsubel_user');
define('DB_PASS', 'your_strong_password');

// Public base URL — no trailing slash
define('APP_BASE_URL', 'https://yourdomain.com');

// 'production' hides errors; use 'development' only on a local machine
define('APP_ENV', 'production');
```

Important notes:

- Use `APP_BASE_URL`, not `BASE_URL`. The application derives `BASE_URL` automatically.
- If the site is installed in a subfolder, include it: `https://yourdomain.com/lawsubel`.
- Never commit or publicly upload `config.local.php`. It is already excluded by `.gitignore`.

### Step 4 — Set permissions

```bash
chmod 755 uploads uploads/products uploads/services uploads/gallery uploads/logo
```

On cPanel, use File Manager to set those directories to `755`.

---

## 5. First Login and Forced Password Change

After importing `schema.sql`, the built-in administrator account is:

- **Username:** `admin`
- **Temporary password:** `Lawsubel@2026`

The account is flagged to require a password change. On first login the CMS redirects to **Change Password** and will not allow access to any other admin page until the temporary password is replaced.

Choose a password with:

- at least 12 characters
- at least one upper-case letter
- at least one lower-case letter
- at least one number

After saving, the temporary password stops working.

### Existing installation?

If the site was installed from an older copy of the schema, run these migrations once, in order:

```bash
mysql -u lawsubel_user -p lawsubel_db < database/migrations/2026-11-16-admin-password-change.sql
mysql -u lawsubel_user -p lawsubel_db < database/migrations/2026_11_17_provisions_store.sql
```

The first adds the `must_change_password` column, resets the `admin` account to the temporary password above, and repairs the homepage call-to-action URLs. The second adds product pack sizes (`products.unit`), creates the four Provisions Store subcategories, and seeds the starter product catalogue. Both are safe to run once on an existing installation; the provisions migration updates existing rows by slug instead of duplicating them.

### Emergency password reset

Generate a new bcrypt hash:

```php
<?php
echo password_hash('YourNewPassword', PASSWORD_BCRYPT, ['cost' => 12]);
```

Then update the database:

```sql
UPDATE admins
SET password_hash = '$2y$12$REPLACE_WITH_THE_GENERATED_HASH',
    must_change_password = 0
WHERE username = 'admin';
```

---

## 6. Required Settings Before Go-Live

Log into the admin panel at `/admin/` and open **Settings**. Replace every placeholder with real business information:

- Business phone number
- WhatsApp number in international format, digits only (for example `233244000000`)
- Business email address
- Business address
- Social media URLs
- Notification email for contact-form messages
- Sender ("From") email on your own domain, for reliable delivery
- Logo and any gallery images

The site deliberately shows “Not yet configured” instead of inventing contact details. The floating WhatsApp button stays hidden until a WhatsApp number is saved.

Suggested pre-launch content checks:

- Review the supplied SVG brand logo and replace it if the client has an official version
- Upload real project and product photos in **Gallery**
- **Review every provision price, pack size and stock status** — the catalogue shipped with the site uses starter prices that must be confirmed against the client's real stock
- Review every product price, description and availability status
- Review service descriptions and request-button text
- Confirm the privacy policy and terms reflect the real business

---

## 7. URL Rewriting and Subfolder Installs

### Domain root (recommended)

Upload the project so `.htaccess` sits in the document root, usually `public_html/`. The included `.htaccess` uses a portable rewrite fallback so the custom 404 page works without any path editing.

### Subfolder install

If the site lives at `https://example.com/lawsubel`, the rewrite fallback still serves the custom 404 page. Set only the base URL:

```php
define('APP_BASE_URL', 'https://example.com/lawsubel');
```

All internal links, canonical URLs, uploaded-image URLs, `robots.txt`, and `sitemap.xml` adapt to `APP_BASE_URL`.

If your host handles missing files outside `mod_rewrite`, you may also update the optional error-document line in `.htaccess`:

```apache
ErrorDocument 404 /lawsubel/404.php
```

### Apache VirtualHost (VPS/dedicated server)

Ensure overrides are allowed:

```apache
<Directory /var/www/html>
    AllowOverride All
    Require all granted
</Directory>
```

If `mod_rewrite` is unavailable, contact the hosting provider. It is enabled on most shared hosting.

---

## 8. Mail Configuration

Contact-form submissions are always saved in **Admin → Messages**. Email notification is attempted through PHP's `mail()` function when a notification address is configured.

In **Settings → Email**, set:

- **Admin Notification Email** — where new enquiries should arrive
- **From Email Address** — a sender on the website's own domain, for example `noreply@yourdomain.com`
- **Mail From Name** — the display name recipients see

If the From address is left blank, the application derives `noreply@` from the configured domain.

On shared hosting this often works without extra setup, but deliverability varies. For reliable production email, use an SMTP service and replace the transport in `includes/mailer.php` with an SMTP library or your host's SMTP endpoint.

Always send a real test message after deployment and confirm it arrives in the business inbox and is visible in **Messages**.

---

## 9. WhatsApp Configuration

1. Open **Admin → Settings → Contact**.
2. Enter the WhatsApp number with country code, digits only.
3. Save.

Example for a Ghanaian number: `233244000000`.

The floating WhatsApp button, navigation CTA and product inquiry buttons all use this number automatically. If the field is empty, the WhatsApp button is hidden rather than linking to an invalid number.

---

## 10. Admin CMS Guide

Access the CMS at `/admin/login.php`.

### Dashboard

Shows product, service, message, gallery and FAQ counts, plus recent messages.

### Products

- **Products** — view, toggle active/featured, delete
- **Add Product** — name, auto-generated slug, category, description, price, image
- **Edit Product** — update fields, replace the main image, add extra images
- Slugs must be unique; the form reports a friendly error instead of failing at the database

### Provisions Store

The public store lives at `/provisions.php`. It groups products under **Provisions & Beverages** and four subcategories: Foodstuff & Groceries, Beverages & Drinks, Wine & Spirits, and Household & Personal Care. Customers can filter by category, search, sort by price or name, see pack sizes and stock status, and send a WhatsApp inquiry.

Open **Provisions Store** in the admin sidebar to:

- See totals for all store products, visible products, out-of-stock items and categories
- Search or filter the store catalogue
- **Add Provision Product** — the category list is restricted to the store, so products cannot be filed under Borehole Equipment by mistake
- **Edit** — update the name, description, price, sale price, pack size/unit, availability and image
- Toggle a product active/inactive, or delete it
- **View Store** — opens the public storefront in a new tab

To add or rename a store section, open **Categories**. Choose **Provisions & Beverages** as the parent when creating a new subcategory. A category with subcategories or products cannot be deleted until those items are moved or removed.

**Important:** the products and prices created by the schema/migration are starter values for demonstration. Confirm the real brands, pack sizes and prices with the client, then edit each product in **Provisions Store**. Products with no price show “Contact for Price”; the starter catalogue is fully priced so customers always see a figure.

### Services

- **Services** — view, toggle, delete
- **Add/Edit Service** — name, slug, description, price information, Font Awesome icon class, CTA text, image

### Gallery

- **Gallery** — view, toggle active/featured, delete (removes the file)
- **Upload Image** — title, caption, category, featured flag

### FAQs

- **FAQs** — add, edit, reorder, toggle and delete
- FAQs are grouped by category on the public page

### Messages

- **Messages** — all contact submissions, filterable by status
- Opening a message marks it as read
- Reply by email or WhatsApp from the message view
- Status options: Unread, Read, Replied, Spam

### Settings

Configure business information, homepage content, social links, contact options and email settings. Changes take effect immediately.

### Change Password

Available from the sidebar at any time. A forced change is required after the first login or an administrative reset.

---

## 11. Security Notes

- The first admin login must replace the temporary password.
- `config/config.local.php` is excluded from version control by `.gitignore`.
- `.htaccess` denies direct access to `config/`, `includes/`, `models/`, `database/` and `docs/`.
- `uploads/.htaccess` prevents execution of uploaded scripts.
- All database access uses prepared statements.
- All admin forms use CSRF tokens that rotate after each verification.
- Login attempts are rate-limited (5 failures per 15 minutes per IP).
- Session cookies are HTTP-only and use `SameSite=Lax`; the secure flag is enabled automatically on HTTPS.
- Security headers include CSP, HSTS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` and `Permissions-Policy`.
- Public error pages never expose stack traces in production.

For HTTPS, obtain a certificate from the host or Let's Encrypt and force HTTPS at the host level. `APP_ENV` must be `production` on the live site so errors are hidden.

---

## 12. Backup and Maintenance

### Weekly

- Export the database:
  ```bash
  mysqldump -u lawsubel_user -p lawsubel_db > backup_$(date +%Y%m%d).sql
  ```
- Download the `uploads/` directory.

### Before any update

- Take a full database and file backup.
- Test the update on a staging copy first.
- Keep `config.local.php` backed up separately.

### Routine checks

- Review **Messages** for new enquiries.
- Keep PHP and MySQL patched through the hosting control panel.
- Re-test the contact form after mail or hosting changes.

---

## 13. Deployment Checklist

Use this list before handing the site to the client:

- [ ] Database created and `database/schema.sql` imported
- [ ] `config/config.local.php` created from the example with real credentials
- [ ] `APP_BASE_URL` matches the live domain and protocol exactly
- [ ] `APP_ENV` set to `production`
- [ ] `.htaccess` uploaded and the custom 404 page verified
- [ ] `uploads/` and its subdirectories are writable (`755`)
- [ ] Logged in as `admin` and replaced the temporary password
- [ ] Business phone, WhatsApp, email, address and social links saved in Settings
- [ ] Notification email saved and a test contact message received
- [ ] Real logo and gallery images uploaded
- [ ] Product and service content reviewed
- [ ] `/sitemap.xml`, `/robots.txt` and a deliberately missing URL tested
- [ ] HTTPS enabled and forced
- [ ] Database and uploads backed up

---

## 14. Troubleshooting

| Symptom | Likely cause | Fix |
|---------|--------------|-----|
| Blank page or HTTP 500 | PHP error or wrong credentials | Set `APP_ENV` to `development` temporarily and check the PHP error log |
| “Database connection failed” | Wrong DB credentials or missing database | Recheck `config.local.php`; confirm the database exists |
| `sitemap.xml` or `robots.txt` returns 404 | `mod_rewrite` disabled or `.htaccess` not uploaded | Enable `mod_rewrite`; confirm `AllowOverride All` |
| Styles or images missing in a subfolder | Wrong `APP_BASE_URL` | Set the full subfolder URL, without a trailing slash |
| Custom 404 not shown | `mod_rewrite` disabled or `.htaccess` missing | Enable `mod_rewrite` and confirm `AllowOverride All`; optionally set the correct `ErrorDocument` path |
| Login says invalid credentials | Password was already changed | Reset the hash with the SQL in section 5 |
| Contact email not received | Host blocks `mail()` | Use SMTP or check the hosting mail logs; messages are still saved in the CMS |
| Upload fails | Directory not writable or file too large | Set `uploads/` to `755`; maximum image size is 5 MB |

---

## 15. Future Enhancements

Possible next-phase improvements:

- Dedicated quote-request form with location and borehole-depth fields
- Rich-text editor for long product and service descriptions
- Drag-and-drop gallery ordering
- SMTP/PHPMailer integration
- Per-product and per-service SEO fields
- Multiple admin users with roles
- Site-wide search
- WhatsApp Business API integration
- English/French language toggle

---

*Lawsubel Enterprise Website — PHP, MySQL, and vanilla CSS/JS.*
