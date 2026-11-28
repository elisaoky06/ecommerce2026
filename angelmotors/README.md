# AngelMotors

E-commerce and service booking web app for AngelMotors, a car parts and servicing business in Ghana.
PHP 8 (MVC-style), MySQL/MariaDB via PDO, vanilla JS and CSS.

## Local setup (XAMPP)

1. Put the project at `C:\xampp\htdocs\angelmotors` and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy `settings/config.sample.php` to `settings/config.php` and check the `db` values (XAMPP default: user `root`, empty password).
3. Create the database and import the SQL files, either in phpMyAdmin (create `angelmotors` with collation `utf8mb4_unicode_ci`, then import `database/schema.sql` followed by `database/seed_data.sql`) or from a terminal:
   ```
   C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE angelmotors CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   C:\xampp\mysql\bin\mysql -u root angelmotors < database\schema.sql
   C:\xampp\mysql\bin\mysql -u root angelmotors < database\seed_data.sql
   ```
4. Open http://localhost/angelmotors/

Re-running `schema.sql` drops and recreates all tables, so it also works as a reset.

### Demo accounts (seed data)

| Role     | Email                    | Password       |
|----------|--------------------------|----------------|
| Admin    | admin@angelmotors.test   | Admin@12345    |
| Customer | kwame@example.com        | Customer@123   |
| Customer | ama@example.com          | Customer@123   |

Change or delete these before going live.

## Folder structure

```
angelmotors/
├── index.php              Public pages live in the root (index, shop, product, cart, ...)
├── admin/                 Admin dashboard pages (admin role only)
├── actions/               Form/AJAX handlers: validate, call a controller, redirect or return JSON
├── controllers/           Logic between actions/pages and models
├── classes/               Models (one per table/area) + Database.php, Model.php
├── views/
│   ├── layouts/           Shared header/footer for the shop and admin
│   └── partials/          Reusable pieces (product card, flash messages, ...)
├── settings/
│   ├── config.sample.php  Template, committed
│   ├── config.php         Real credentials, git-ignored
│   ├── core.php           Bootstrap: config, BASE_URL, session, autoload
│   └── helpers.php        e(), url(), asset(), CSRF, flash, view()
├── assets/                css/, js/, img/
├── uploads/products/      Admin-uploaded product images (no script execution)
├── storage/logs/          PHP error log in production
├── database/              schema.sql, seed_data.sql
└── .htaccess              Blocks web access to settings/, classes/, views/, database/, ...
```

Request flow: page or `actions/*.php` → `settings/core.php` → controller → model (`classes/`) → PDO.
Pages render with `view('name', $data)` from `views/`.

## Pages so far

| URL | What it does |
|---|---|
| `index.php` | Homepage: hero slider, vehicle finder, services, featured parts, categories |
| `shop.php` | Catalogue with keyword search, category, brand, price, stock and genuine filters, sorting, pagination. `?make=&model=&year=` picks a vehicle, which is remembered in the session; `?clear_vehicle=1` forgets it |
| `product.php?slug=…` | Product page with stock status, genuine badge, "fits your vehicle" check, fitment table, reviews |
| `login.php`, `register.php` | Customer accounts (admins use the same login and land on `admin/`) |
| `account.php` | Orders, service bookings and saved vehicles |
| `team.php` | "Meet The Angels": team carousel (lead/CEO centred) with profiles. Nav label: Team |
| `cart.php` | Cart (guests too; merged into the account at login). Add-to-cart works without a page reload |
| `checkout.php` | Pickup or delivery, delivery address + map pin, contact details. Places the order (stock reserved). Paystack payment comes next |
| `order.php?n=…` | Customer order page: confirmation, status tracker, items, delivery pin |
| `contact.php` | Contact details, message form (saved to Admin → Messages) and "How to find us" map |
| `team-member.php?id=…` | Individual team profile (opened by tapping a photo on the team page) |
| `book-service.php` | Book a service: choose service, vehicle (saved or new), date and time slot (live bay availability), notes. Guests can fill it in and log in to confirm |
| `booking.php?ref=…` | Booking tracker: progress steps, timeline of updates from the workshop, cancel while pending/confirmed |
| `faq.php` | FAQ with topic list, live search and highlighting (managed in Admin → FAQ) |
| `credits.php` | Image credits for Creative Commons photos (linked in the footer) |
| `coming-soon.php` | Temporary placeholder for return policy and pricing pages until step 7 |

### Admin (admin role only)

| URL | What it does |
|---|---|
| `admin/` | Dashboard: stock alerts, pending orders, today's bookings, revenue |
| `admin/products.php` | Product list with search/filters, quick stock adjust (+/−) or set |
| `admin/product-form.php` | Create/edit product, upload photos (main image), vehicle fitment, archive/delete |
| `admin/categories.php`, `admin/brands.php` | Manage categories (with sub-categories and icons) and brands |
| `admin/vehicles.php` | Vehicle makes and models (year ranges) used by the finder and fitment |
| `admin/orders.php`, `admin/order.php` | Orders by status, order detail, update order and payment status |
| `admin/bookings.php` | Day schedule by time slot and bay capacity, week strip, status updates with customer timeline notes |
| `admin/customers.php` | Customers with order/booking totals; enable or disable accounts |
| `admin/team.php` | Team profiles for the Meet The Angels page (photo, bio, socials, lead) |
| `admin/messages.php` | Contact form inbox (unread count in the sidebar) |
| `admin/faqs.php` | FAQ questions and answers (tokens `{delivery_fee}` `{phone}` `{email}` `{address}`) |

## Database migrations

Existing databases: run new files in `database/migrations/` in order, e.g.
```
C:\xampp\mysql\bin\mysql -u root angelmotors < database\migrations\002_team_members.sql
C:\xampp\mysql\bin\mysql -u root angelmotors < database\migrations\003_checkout_contact.sql
C:\xampp\mysql\bin\mysql -u root angelmotors < database\migrations\004_faqs_product_photos.sql
C:\xampp\mysql\bin\mysql -u root angelmotors < database\migrations\005_password_resets.sql
```
Run each file once. Fresh installs get every table from `schema.sql` (then run 002 for the placeholder team and 003's last block for their photos). The team profiles are placeholders; replace them in Admin → Team.

## Maps

Maps use [Leaflet](https://leafletjs.com) with OpenStreetMap tiles: no API key or billing account needed. Set the shop pin in `settings/config.php` under `business.map` (lat/lng). The current pin is approximate (central Madina) because Halogen St is not on OpenStreetMap yet; replace it with the exact coordinates from Google Maps.

## Photos

Workshop and car photos in `assets/img/photos/` are from [Unsplash](https://unsplash.com) (free to use under the Unsplash License). Replace them with your own workshop photos whenever possible. The team portraits in `assets/img/team/` are Unsplash stock photos used as placeholders; upload real staff photos in Admin → Team. Placeholder product photos in `assets/img/products/` are Creative Commons images from Openverse (mostly Flickr), resized only; each is credited on `credits.php` (data in `assets/img/products/credits.json`). They illustrate the type of part, not the exact item. Replace them by uploading real photos per product in the admin (stored in `uploads/products/`).

## Login-first

By default visitors must log in or create an account before seeing any page: every URL redirects guests to `login.php` (which links to registration), and after login they continue to the page they asked for, or the homepage. To let guests browse freely, set `'app' => ['require_login' => false]` in `settings/config.php`.

## Forgot password

`login.php` links to `forgot-password.php`. A reset link (single use, 60 minutes, stored only as a SHA-256 hash, max 3 requests per hour per account) is emailed to the customer; `reset-password.php` sets the new password.

- **XAMPP / local:** keep `'mail' => ['driver' => 'log']`. Emails are saved as HTML files in `storage/mail/`, and the page shows the link for testing.
- **Live hosting:** set `'mail' => ['driver' => 'mail', 'from' => 'no-reply@yourdomain']` and set `app.base_url` to the full address (e.g. `https://yourdomain.com`) so links in emails point at your site.

## Admin access

Log in at `login.php` with an admin account (demo: `admin@angelmotors.test` / `Admin@12345`); you land on `admin/`. When an admin is logged in, a red **Admin** button shows in the site header, and the footer has a **Staff login** link. Customer accounts get "access denied" on admin pages.

Booking rules (opening hours, slot length, bays per slot, closed days, days ahead) are in `settings/config.php` under `booking`. Optional: `min_notice_minutes` (default 120) for same-day bookings.

## Security notes

- Passwords: `password_hash()` (bcrypt), rehashed on login if the algorithm changes.
- Sessions: ID regenerated on login/logout, HttpOnly + SameSite=Lax cookies, Secure on HTTPS.
- CSRF token on every POST form, including logout.
- Roles are re-read from the database on each request; admin pages call `Auth::requireAdmin()`.
- Login is locked for 15 minutes after 5 failed attempts for the same email + IP (files in `storage/cache/`).
- All queries use PDO prepared statements; all output is escaped with `e()`.

## Paths

Nothing is hardcoded to localhost. `BASE_URL` is detected from the folder the app runs in
(`/angelmotors` on XAMPP, empty at a domain root). Always build links with `url('page.php')`
and `asset('css/app.css')`. To force a value, set `app.base_url` in `settings/config.php`.
