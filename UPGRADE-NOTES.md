# Update — separate admin/customer sign-ins, multi-currency, uploads (30 Nov 2026)

## Run once after pulling (on your Mac and on the live server)

```bash
php artisan migrate            # adds login_activities + currency columns on orders/payments (no data removed)
php artisan lola:sync-uploads  # copies any images from storage/app/public into public/storage, checks it's writable
php artisan optimize:clear
```
On XAMPP use `/Applications/XAMPP/bin/php artisan …`.

**After deploying, everyone has to sign in again once** (the admin now has its own sign-in).

## Sign-ins: admin and customers are now completely separate
- Two separate sign-ins: customers use **/login** (or Google), staff use **/admin/login**. Each has its own session,
  so you can be signed in to the admin and to the shop as a customer in the same browser, and signing out of one
  doesn't sign you out of the other.
- Staff accounts are refused on the shop login and on Google sign-in; customer accounts are refused on the admin login.
  (Use a separate email if a staff member also wants to shop.)
- **Login activity** (Staff & access → Login activity): every sign-in, wrong password, refused attempt and sign-out,
  marked *Admin · role* or *Customer*, with password/Google, device and IP.
- The admin header shows "Admin account · email"; the shop shows "Signed in as customer". Staff browsing the shop see a dark
  bar saying they are signed in to the admin.
- Google sign-up/sign-in for customers still needs the Google client ID/secret in **Store settings → Google sign-in**.

## Currency
- **Store settings → Currency**: the *base currency* (₦ NGN) is what you enter prices, delivery fees and reports in.
- Tick extra currencies (USD, GBP, EUR, CAD …), type the rate ("1 USD = 1550 NGN") or press **Fill in today's rates**,
  optionally add a % buffer, and Save. Shoppers then get a currency switcher in the header, see converted prices,
  and pay in that currency (Stripe for all; Paystack only for NGN, GHS, ZAR, KES, USD).
- Orders store the base amounts (so reports add up) plus the currency, rate and amount the customer actually paid.
  Changing a rate later never changes an existing order.
- Changing the base currency does **not** convert product prices.

## Uploads
- Uploads now go straight into `public/storage` (the folder the site serves). Before, they went to `storage/app/public`
  and only showed up if a `storage:link` symlink existed — on this project `public/storage` was a copied folder, so new
  uploads didn't appear.
- Large phone photos are rotated upright and resized to 1600px; file names are cleaned; JPG/PNG/WebP/GIF accepted;
  clear messages for too-big files and iPhone HEIC photos, checked in the browser before uploading.
- `public/.user.ini` raises PHP upload limits on cPanel (20 MB per file, 100 MB per save).
- If the live site's web root is not `lola/public` (e.g. files copied into `public_html`), add
  `PUBLIC_UPLOADS_PATH=/home/<user>/public_html/storage` to the server's `.env`.
- The per-request auth logger (`DebugAuth`) was removed — it was writing a line to `storage/logs/laravel.log`
  on every page view (the log was ~99 MB). You can empty that file.

---

# Lola store upgrade — setup notes

## 1. Run once after pulling these changes

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/lola
/Applications/XAMPP/bin/php artisan migrate
/Applications/XAMPP/bin/php artisan optimize:clear
```

The new migration (`2026_11_19_000001_upgrade_store_schema.php`) only **adds** columns/tables and
back-fills order numbers on existing orders — it doesn't delete any data.

## 2. Configure the store

Sign in at **/admin/login** → **Store settings**:

| Setting | Where to get it |
|---|---|
| Currency, delivery fee, free-delivery threshold, VAT | Your choice (default ₦ NGN) |
| Paystack public/secret key | dashboard.paystack.com → Settings → API Keys & Webhooks |
| Paystack webhook URL | Copy the URL shown on the settings page into Paystack |
| Stripe keys + webhook secret | dashboard.stripe.com → Developers (event: `checkout.session.completed`) |
| Google client ID/secret | console.cloud.google.com → Credentials → OAuth client (Web). Add the redirect URI shown on the settings page |
| Bank transfer details, WhatsApp number | Shown to customers at checkout / after ordering |

Keys can also go in `.env` — see `.env.store.example`. Values saved in the admin take priority.
Secret keys saved in the admin are stored encrypted.

**Password reset emails** need real mail settings in `.env` (see the Gmail example in `.env.store.example`).
Until mail is set up, "Forgot password" shows a friendly error instead of crashing.

Paystack, Stripe and Google all need a public URL for callbacks/webhooks. On localhost use test keys;
webhooks won't reach you locally, but the redirect-back confirmation still works.

## 3. What changed

**Logins**
- `/login`, `/register` = customers. `/admin/login` = staff. Old `/userlogin` and `/adminlogin` redirect.
- Fixes the bug where customers were sent to the admin login: customer pages now always send guests to
  the customer login, admin pages to the admin login.
- Customers can no longer open admin pages (before, any signed-in customer could).
- Customer accounts are refused on the admin login.
- "Continue with Google" sign-up/sign-in for customers.
- Password reset works for both (the email link opens the right screen).
- Super Admin role has full access automatically.

**Cart & checkout**
- Guests can add to bag; the bag moves into their account when they sign in.
- Stock is checked when adding, re-checked at checkout and reserved inside a database lock, so the
  last item can't be sold twice. Cancelled/failed/refunded orders put stock back.
- Prices are always re-read from the database at checkout (not trusted from the browser).
- Payment methods: Paystack, Stripe, bank transfer, pay on delivery / WhatsApp (toggle in settings).
- Online payments are verified with the gateway (amount + currency) on return and by webhook, and
  only counted once.
- Customers can retry an unpaid online payment or cancel a pending order from **My account**.

**Admin (now matches the csskabba-portal look)**
- Dashboard: revenue, orders, average order value, new customers (each vs previous period),
  revenue/orders chart, sales by category, best sellers, low stock, needs-attention bar, date ranges.
- Orders: filters, search, inline status change, order page with timeline, mark paid / refunded,
  re-check payment with gateway, printable invoice, Excel export.
- Transactions: every payment attempt, filters, export.
- Sales report: paid sales only (cancelled/refunded excluded), gross profit when cost price is set, export.
- Point of sale: in-store sales that update stock and count in reports.
- Customers, products (filters, gallery, cost price, stock log), stock movements, categories,
  brands, tags, units, variants, stores, staff users, roles, permissions, store settings.

**Shop**
- New storefront design: home, shop with filters/sorting/price range, product page with gallery,
  reviews (verified buyers, one per customer), wishlist, live search, mini-cart, account and order tracking.
- Only published products are shown.

## 4. Tests

```bash
/Applications/XAMPP/bin/php artisan test
```
16 tests cover logins, cart, checkout, payments, stock, reports and every admin/shop page.

## 5. Files that are no longer used

These old files are no longer used and can be deleted when you're ready:
`app/Http/Controllers/Auth/UserLoginController.php`, `resources/views/product/add.blade.php`,
`resources/views/product/edit.blade.php`, `resources/views/{tag,unit,brand,store,category,variant}/{add,edit}.blade.php`,
`resources/views/frontend/user-dashboard.blade.php`, `resources/views/frontend/billing-address-edit.blade.php`,
`resources/views/sale/index.blade.php`, `resources/views/pos/{add,edit}.blade.php`, the `_claude_tmp/` folder.
