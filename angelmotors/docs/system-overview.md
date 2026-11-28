# AngelMotors: Systems Overview and Architecture

**Project:** AngelMotors, an e-commerce and service-booking web application for a car parts and servicing business (AngelMotors, from Glomasana Royal Ventures, 7 Halogen St, Madina, Accra).
**Technology:** PHP 8.2 (MVC-style), MySQL/MariaDB 10.4 via PDO, vanilla JavaScript and CSS, Apache (XAMPP locally, shared hosting in production).
**Method:** This overview follows the five-step Systems Development Life Cycle (SDLC): systems analysis/planning, systems design, building the system, testing, and implementation (Laudon & Traver, Figure 4.5).

---

## 1. Systems Analysis / Planning

The business currently depends on walk-in customers. The system's purpose is to let customers find parts that fit their vehicle, buy them online, and book servicing, while giving staff one place to manage stock, orders and the workshop schedule.

### 1.1 Business objectives, system functionality and information requirements

| Business objective | System functionality | Information requirements |
|---|---|---|
| Display goods | Digital catalogue with categories, brands, search, filters and sorting | Product name, description, price, images, category, brand, stock status |
| Help customers buy the right part | Vehicle fitment finder (make → model → year) and "fits your vehicle" check | Vehicle makes, models and year ranges; which parts fit which models and years |
| Provide product information | Product database and product pages | SKU, price, compare-at price, stock level, warranty, genuine/OEM flag, reviews |
| Execute a transaction | Shopping cart and checkout (pickup or delivery, map pin) | Cart lines, delivery address, landmark, GPS pin, contact details, order totals; payment status (online payment via Paystack planned) |
| Offer workshop services online | Service booking with calendar, time slots and bay capacity; booking tracker | Services, prices, durations; booking date, time slot, vehicle, status history |
| Accumulate customer information | Registration, login, account area (orders, garage, bookings) | Name, email, phone, hashed password, saved vehicles |
| Provide after-sale support | Order and booking tracking, return policy, FAQ, contact form | Order and booking status, return terms, FAQ content, customer messages |
| Manage inventory | Admin stock control with low-stock alerts and per-model parts | Stock quantity, reorder level, product ↔ vehicle fitment |
| Understand business performance | Admin dashboard | Sales by month, order pipeline, low stock, new customers, activity feed |
| Build trust | Team page, transparent pricing, genuine-part badges, policies | Staff profiles, warranty and return terms, business contact and location |

### 1.2 Users

| User | Main tasks |
|---|---|
| Customer | Register/log in, find parts for their car, buy, book servicing, track orders and bookings, manage saved vehicles |
| Administrator (staff) | Manage products, stock, categories, brands, vehicle fitment, orders, the service schedule, customers, FAQ, team and messages |

---

## 2. Systems Design

### 2.1 Architecture overview (three tiers)

```
┌──────────────────────────────────────────────────────────────────────┐
│ CLIENT TIER (browser)                                                │
│  HTML pages rendered by PHP · CSS (responsive) · vanilla JavaScript   │
│  Leaflet maps · fetch() calls for cart, drawer and address checks     │
└───────────────────────────────┬──────────────────────────────────────┘
                                │ HTTPS (GET pages, POST forms + CSRF token)
┌───────────────────────────────▼──────────────────────────────────────┐
│ APPLICATION TIER (Apache + PHP 8)                                     │
│  Bootstrap (settings/core.php): config, sessions, autoloading,        │
│                                 login gate                            │
│  Pages & admin pages  →  Controllers  →  Models (classes/)            │
│  Actions (form/AJAX handlers)  →  Controllers  →  Models              │
│  Views (views/) render HTML                                           │
└───────────────────────────────┬──────────────────────────────────────┘
                                │ PDO prepared statements
┌───────────────────────────────▼──────────────────────────────────────┐
│ DATA TIER (MySQL / MariaDB, InnoDB, utf8mb4)                          │
│  21 tables: users, catalogue, fitment, cart, orders, payments,        │
│  bookings, content, security                                          │
└──────────────────────────────────────────────────────────────────────┘

External services (browser-side): OpenStreetMap tiles + Nominatim address
lookup, Google Fonts. Planned: Paystack (Mobile Money and card payments).
```

### 2.2 Application layers (MVC-style)

| Layer | Location | Responsibility |
|---|---|---|
| Presentation (View) | `views/` (layouts, partials, page views), `assets/css`, `assets/js` | Renders HTML; reusable pieces (product card, cart panel, logo, vehicle finder); client-side behaviour (calendar/clock, map pin, cart drawer, dialogs) |
| Entry points | Root pages (`shop.php`, `checkout.php`, …), `admin/*.php` | Receive GET requests, check access, ask controllers/models for data, choose a view |
| Request handlers | `actions/*.php`, `actions/admin/*.php` | Receive POST requests (forms and AJAX), verify CSRF, call controllers, redirect or return JSON |
| Controllers (business logic) | `controllers/` | Validation and workflows: checkout, booking, authentication, password reset, admin catalogue and product editing, shop filtering |
| Models (domain + data access) | `classes/` | One class per area (Product, Order, Booking, Cart, User, …), all SQL via prepared statements; shared `Model` base class and `Database` (PDO) connection |
| Cross-cutting services | `classes/`, `settings/` | Authentication and roles (`Auth`), validation (`Validator`), login throttling, uploads (`ImageUpload`), email (`Mailer`), schedule rules (`Schedule`), helpers (escaping, URLs, CSRF, flash messages) |
| Configuration | `settings/config.php` (not committed), `config.sample.php` | Database credentials, base URL, business details, map location, booking rules, delivery fee, return terms, mail driver |
| Data | `database/schema.sql`, `database/migrations/` | Table definitions and incremental changes |

**Request flow example (placing an order):**
`checkout.php` (shows the form) → user submits → `actions/checkout.php` (POST + CSRF check) → `CheckoutController::place()` (validates input, map pin within Ghana) → `Order::placeFromCart()` (one database transaction: lock products, re-check stock and prices, create order and line items, reduce stock, empty the cart) → redirect to `order.php` (confirmation and tracker).

### 2.3 Key modules

| Module | Customer side | Admin side | Main components |
|---|---|---|---|
| Authentication & accounts | Register, login, forgot/reset password, account dropdown | Role-based access to `admin/` | `Auth`, `User`, `AuthController`, `PasswordReset`, `LoginThrottle`, `Mailer` |
| Catalogue & search | Shop with search, category/brand/price/stock filters, sorting, product pages | Products, images, categories, brands | `Product`, `Category`, `Brand`, `ShopController`, `AdminProductController`, `ImageUpload` |
| Vehicle fitment | Vehicle finder, "fits your vehicle", My garage | Makes/models, parts per model | `VehicleCatalog`, `product_fitment` |
| Cart & checkout | Cart drawer and page, pickup/delivery, map pin with address check | — | `Cart`, `CheckoutController`, `Order`, Leaflet + Nominatim |
| Orders | Order confirmation, tracker, My orders | Order list, status and payment updates, delivery map | `Order` |
| Service booking | Calendar + clock booking, booking tracker, cancel | Day schedule by slot and bay, status updates with customer notes | `Booking`, `Schedule`, `BookingController`, `Service` |
| Inventory | Stock status on products | Stock adjust, low-stock alerts, inventory watch | `Product`, `AdminStats` |
| Content & trust | FAQ, return policy, team, contact, image credits | FAQ, team, messages inbox | `Faq`, `TeamMember`, `ContactMessage` |
| Reporting | — | Dashboard: sales chart, pipeline, KPIs, activity | `AdminStats` |
| Payments (planned) | Paystack Mobile Money/card | Payment records | `payments` table (ready), integration pending |

### 2.4 Data design (database)

| Area | Tables |
|---|---|
| Users & security | `users`, `password_resets` |
| Vehicles | `vehicle_makes`, `vehicle_models`, `vehicles` (customers' saved cars) |
| Catalogue | `categories`, `brands`, `products`, `product_images`, `product_fitment`, `reviews` |
| Shopping | `cart`, `orders`, `order_items`, `payments` |
| Servicing | `services`, `bookings`, `booking_status_history` |
| Content | `faqs`, `team_members`, `contact_messages` |

Design choices: foreign keys with cascading rules; order lines copy the product name, SKU and price at purchase time so history stays correct; the delivery GPS pin is stored with each order; booking status history drives the customer's tracking timeline.

### 2.5 Security design

- Passwords hashed with `password_hash()` (bcrypt), rehashed automatically when needed.
- CSRF token on every form and AJAX request; logout is POST-only.
- All SQL through PDO prepared statements; all output escaped.
- Role re-checked from the database on every request; admin pages and actions require the admin role.
- Login throttling (5 failed attempts → 15-minute lock per email + IP).
- Password reset tokens stored only as SHA-256 hashes, single use, 60-minute expiry, rate-limited.
- Uploads checked by real file type and size, stored with random names; script execution blocked in `uploads/`.
- Sessions regenerated on login; HttpOnly and SameSite cookies; sensitive folders blocked by `.htaccess`.

---

## 3. Building the System

| Aspect | Choice |
|---|---|
| Languages | PHP 8.2, SQL, HTML5, CSS3, JavaScript (ES2017, no framework) |
| Database | MySQL/MariaDB with PDO |
| Server | Apache (XAMPP for development) |
| Libraries/services | Leaflet + OpenStreetMap (maps), Nominatim (address lookup), Google Fonts; no other dependencies |
| Version control | Git, with a commit at each working milestone |

The system was built incrementally, each step tested before the next: project scaffold and database → authentication and roles → admin catalogue and stock → customer storefront → cart and checkout → service booking → FAQ, policies and team pages → design refinements and admin dashboard.

---

## 4. Testing

| Type | What was tested |
|---|---|
| Functional | Registration, login, password reset, search and filters, vehicle fitment, cart, checkout, order placement, booking, cancellation, admin CRUD for every module |
| Validation | Required fields, email/phone formats, password rules, map pin inside Ghana, year ranges, prices, uploads (real vs fake images) |
| Security / access | Customers and guests refused on admin pages (403); missing CSRF token rejected; users cannot view other users' orders or bookings (404); login lockout; reset link single use |
| Data integrity | Stock decreases on order and is restored on cancellation; no double-booking of a full slot (row locking); prices taken from the database, not the browser |
| Interface | Screenshots at desktop and phone widths after each change; layout and accessibility checks (labels, keyboard use, focus) |

---

## 5. Implementation / Service Delivery

- **Deployment:** upload files to shared hosting, import the database export, create `settings/config.php` with the host's database details and full `https://` address, enable SSL.
- **Host-agnostic design:** relative paths and auto-detected base URL, no hard-coded localhost; migrations for database changes.
- **Go-live checklist:** change the admin password, remove demo data, set the exact shop map location, return terms and team profiles, switch email to the live mail driver, add Paystack keys.

### Best practices (from the Web Site SDLC) applied

| Best practice | How AngelMotors addresses it |
|---|---|
| Continuous availability (99%+) | Plain PHP/MySQL that runs on any standard host; can move from free to paid hosting without code changes |
| Design for scalability | Layered MVC structure, indexed tables, configuration in one file |
| Build in management for end-to-end delivery | Admin manages the whole flow: stock → order → delivery/pickup → status; bookings from request to completion |
| Plan for growth | Payments table and Paystack integration point ready; migrations for schema changes |
| Design pages for high-speed performance | No heavy frameworks; lazy-loaded images; map library loaded only on pages that need it |
| Understand and optimise workload | Admin dashboard reports sales, orders, bookings, stock and activity |
