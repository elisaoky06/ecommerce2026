# AngelMotors

E-commerce and service booking web app for AngelMotors, a car parts and servicing business in Ghana. PHP 8 (MVC-style), MySQL via PDO, vanilla JS and CSS. No frameworks or build step.

**Live site:** <http://169.239.251.102:442/~elisa.okyere/angelmotors/index.php> (log in or register to browse)

## Features

**Customers**
- Browse and search the parts shop by category, brand and vehicle (make/model "vehicle finder"), with product pages showing photos, a 360° spin view or a 3D model, and reviews.
- Save vehicles in **My Garage** to filter parts that fit them.
- Cart and checkout with **delivery or pickup**. The delivery fee is worked out from the distance between the shop and a pin the customer drops on a map.
- Online payment with **Paystack** (callback page plus a server-to-server webhook).
- Book a **service appointment** in open time slots (opening hours, slot length and number of bays are configurable).
- Account area: orders, bookings, garage, profile. Also register, login and password reset by email.
- FAQ, contact form, team pages and a returns policy page.

**Order automation**
- A paid order is marked *processing*, and the customer gets an invoice email (and an SMS once an SMS provider is switched on; see Live deployment).
- At the next dispatch time it moves to *out for delivery* or *ready for pickup* automatically, and the customer is notified again. This runs on normal page visits, so no cron job is needed.

**Admin panel** (`views/admin/`)
- Dashboard and sales reports with period filters and charts.
- Manage products (images, spin photos, 3D models, fitment), categories, brands, vehicle makes and models.
- Manage orders, bookings, customers, technicians, team members, FAQs, reviews and contact messages.

**Technician dashboard** (`views/technician/`)
- Technicians see their assigned jobs and open jobs, and can accept, decline, start and complete them.

**Security**
- PDO prepared statements, CSRF tokens, password hashing, login throttling, role checks on every admin and technician page.
- `.htaccess` blocks web access to `settings/`, `classes/`, `controllers/`, `database/`, `storage/`, `libs/` and `.sql` / `.md` / `.log` files.

## Local setup (XAMPP)

1. Put the project at `C:\xampp\htdocs\angelmotors` and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy `settings/config.sample.php` to `settings/config.php` and check the `db` values (XAMPP default: user `root`, empty password).
3. Open <http://localhost/angelmotors/> and register an account.
4. To make yourself an admin, run this in phpMyAdmin:

   ```sql
   UPDATE am_users SET role = 'admin' WHERE email = 'you@example.com';
   ```

   The admin panel is then at `/angelmotors/admin` (or `views/admin/admin_dashboard.php`). Technicians are added from **Admin → Technicians**.

On XAMPP, emails are saved to `storage/mail/` and text messages to `storage/sms/` instead of being sent, so you can test everything offline.

## Configuration

Everything lives in `settings/config.php`. It is git-ignored, so never commits real keys. The main sections are:

| Section    | What it controls |
|------------|------------------|
| `env`      | `development` shows errors on screen. `production` logs them instead. |
| `app`      | Name, base URL (auto-detected if empty), timezone, currency, and `require_login` (whether visitors must log in before browsing). |
| `db`       | Database connection. |
| `paystack` | Public and secret API keys. Use test keys locally. |
| `business` | Phone, email, address, WhatsApp, socials, map location, homepage stats. |
| `booking`  | Opening and closing time, slot length, bays per slot, closed days, how far ahead customers can book. |
| `mail`     | `log` (save to `storage/mail/`), `smtp` or `mail`. Sent with PHPMailer. |
| `sms`      | `log` (save to `storage/sms/`) or `arkesel` with an API key and sender name. |
| `orders`   | Automatic dispatch on/off, dispatch times and days, preparation time. |
| `returns`  | Return window, refund days, restocking fee shown on the returns page. |
| `shop`     | Delivery pricing (base fee, base km, per-km rate, road factor, max distance) and products per page. |

## Payments (Paystack)

Online payment is built in with Paystack. At checkout the customer chooses **Pay online now** (Mobile Money, Visa or Mastercard) or **Pay on collection or delivery**.

How an online payment works:

1. **Start.** `PaymentController::start()` gives the payment a unique reference (order number plus a random suffix), records it in `am_payments` as *initialized*, and asks Paystack to initialize a transaction for the order total in pesewas. The customer is then sent to Paystack's secure payment page.
2. **Return.** After paying, Paystack sends the customer back to `views/payment_callback.php?reference=…`.
3. **Verify.** `PaymentController::confirm()` never trusts the redirect alone. It calls Paystack's verify API and marks the order paid only if the status is `success` and the amount, currency and reference all match what was recorded. A payment of the wrong amount is logged and never marked paid automatically.
4. **Webhook.** `actions/paystack_webhook_action.php` receives Paystack's `charge.success` events. It checks the HMAC signature, then runs the same verification. This way an order still gets confirmed if the customer closes the browser before returning to the site.
5. **After payment.** The order moves to *processing*, the customer gets an invoice by email, and the automatic dispatch flow takes over (see Order automation above). Confirming the same payment twice is safe: once a payment is marked *success* it is never processed again.

The live site uses Paystack **test keys**, so the checkout shows a **Test mode** badge and no real money is taken. Use Paystack's test cards or test Mobile Money numbers to try it.

## Live deployment

The site is live at <http://169.239.251.102:442/~elisa.okyere/angelmotors/index.php>, served from a sub-folder (the root `.htaccess` and base-URL auto-detection handle this). It currently runs with:

| Setting         | Live value |
|-----------------|------------|
| `env`           | `production`: errors are logged, not shown. |
| `require_login` | `true`: visitors must log in or register before browsing. |
| Email           | `smtp`: password resets, invoices and order/booking updates are really sent. |
| SMS             | `log`: messages are saved to `storage/sms/` and not sent. Switching to `arkesel` with an API key turns on real texts. |
| Paystack        | Test keys (see above). |

`storage/` and `uploads/` must stay writable by the web server for logs, saved messages and admin uploads.

## Project structure

```
index.php            Home page
actions/             Form and AJAX endpoints (POST handlers, Paystack webhook)
controllers/         Logic that sits between actions/views and the classes
classes/             Models and services (products, orders, bookings, mailer, SMS, Paystack…)
views/               Customer pages
  admin/             Admin panel pages
  technician/        Technician dashboard
  layout/            Shared header, footer and partials (not pages)
  errors/            403 / 404 templates
settings/            config, DB connection, core bootstrap, helpers, access guards
css/  js/            Stylesheets and front-end scripts (vanilla JS)
images/              Built-in product, part, team and site photos
uploads/             Images and 3D models uploaded from the admin panel
storage/             Cache, logs, and saved emails/SMS in "log" mode
libs/PHPMailer/      Third-party mail library
fonts/               Optional licensed logo font (see fonts/README.md)
```

## Credits

Product photo sources are listed on the Credits page (`views/credits.php`, data in `images/products/credits.json`). PHPMailer is used under the LGPL 2.1 licence.
