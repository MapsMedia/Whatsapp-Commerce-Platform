# WhatsApp Store — Version 1.5

A responsive, front-end-only mini store that lets customers browse products, add items to a cart and send the completed order to a business WhatsApp number.

## Files

- index.html
- css/style.css
- js/app.js
- assets/README.txt

## Run it

No server is required.

1. Extract the ZIP.
2. Open `index.html` in Chrome, Edge or another modern browser.
3. Add products to the cart.
4. Click "Order on WhatsApp".

## Customise the business

Open `js/app.js`.

At the top you will find:

```js
const STORE = {
  name: "Urban Glow",
  whatsapp: "27821234567",
  currency: "R"
};
```

Replace the business name and WhatsApp number.

The WhatsApp number must use the international format without `+`, spaces or brackets.

Example:

South African number:
`082 123 4567`

becomes:

`27821234567`

## Customise products

The `PRODUCTS` array in `js/app.js` contains the demo products.

Each product has:

- id
- name
- category
- price
- description
- tag
- art
- bg

Version 1 intentionally uses CSS-generated product artwork so the demo works completely offline. Real product images can be added in the next version.

## Current features

- Responsive mobile/desktop layout
- Product catalogue
- Categories
- Search
- Add to cart
- Quantity controls
- Cart persistence with localStorage
- Automatic totals
- Customer checkout form
- Automatic WhatsApp order message
- Direct WhatsApp contact button
- No database required
- No backend required
- No external libraries required

## Next logical upgrade

Version 1.1 can add real product images, business logo upload/customisation, editable store information and a more powerful product configuration system.


## Version 1.1 additions

- Centralised business branding configuration
- Business tagline
- Optional logo image
- Business location and hours
- Delivery/collection note
- Optional real product images
- CSS fallback artwork remains available when no product image is supplied
- Reusable product image configuration

### Adding a real product image

Put the image inside `assets/`, then change the product in `js/app.js`:

```js
image: "assets/my-product.jpg",
```

If `image` is empty, the store automatically uses its CSS-generated artwork instead.

### Adding a real business logo

Put your logo inside `assets/`, then change:

```js
logoImage: "assets/logo.png",
```

The store will automatically use the image instead of the text logo.

## Important

This is still a front-end-only store. It does not yet have a database or admin panel. Product information is edited inside `js/app.js`.

The next major version should move product/business data into a PHP + MySQL backend so a business owner can manage the store without editing code.


# Version 1.5 — PHP + MySQL Admin

Version 1.5 turns the storefront into a basic working CMS.

## Requirements

- XAMPP
- Apache
- MySQL
- PHP 8.x recommended
- phpMyAdmin

## Installation

1. Copy the entire `whatsapp-store-v1_2` folder into:
   `C:\xampp\htdocs\`

2. Start **Apache** and **MySQL** in XAMPP.

3. Open phpMyAdmin.

4. Create a database named:
   `whatsapp_store`

5. Import:
   `database.sql`

6. Check `config/db.php`.
   The default XAMPP settings are:
   - host: 127.0.0.1
   - database: whatsapp_store
   - user: root
   - password: blank

7. Open:
   `http://localhost/whatsapp-store-v1_2/setup_admin.php`

8. Create the administrator account.

9. **Delete `setup_admin.php` immediately after creating the account.**

10. Open:
   `http://localhost/whatsapp-store-v1_2/admin/login.php`

11. The storefront is:
   `http://localhost/whatsapp-store-v1_2/`

## What works now

### Public storefront

- Products come from MySQL.
- Categories come from MySQL.
- Business name/tagline/WhatsApp number come from MySQL.
- Available products automatically appear.
- Cart remains in the customer's browser.
- WhatsApp checkout remains direct click-to-chat.

### Admin dashboard

- Secure session login
- Product list
- Add product
- Edit product
- Delete product
- Hide/show products
- Product image upload
- Category creation
- Business settings
- WhatsApp number management
- Business location/hours

## Security notes

This version includes prepared SQL statements, password hashing, session authentication and MIME/size checks for uploaded images.

For a production deployment, add HTTPS, CSRF protection, stricter server configuration, rate limiting, secure session cookie settings, server-side permission checks for all tenant IDs, and stronger upload isolation.

## Multi-business note

V1.5 no longer uses a hard-coded business ID. Public storefronts resolve by slug, and authenticated admin sessions resolve their own business ID.

The architecture already separates businesses, admins, categories and products. A later SaaS version can replace the fixed business ID with the logged-in/admin business ID and add business registration, subscriptions and individual storefront URLs.


# Version 1.5 — Store Builder

V1.3 adds a visual storefront customisation layer.

## New builder features

- Change business name and tagline
- Upload a logo
- Upload a hero/banner image
- Change hero heading and description
- Choose primary and secondary brand colours
- Show/hide hero section
- Show/hide categories
- Show/hide contact section
- Enable/disable delivery
- Add Instagram, Facebook and TikTok links
- Live preview in the admin dashboard
- Public storefront reads all customisation values from MySQL

## Database note

V1.3 includes an updated `database.sql`. If you are installing V1.3 fresh, import that file.

If you already installed V1.2 and want to upgrade instead of starting over, add the following columns to the `businesses` table:

- hero_title
- hero_text
- hero_image
- primary_color
- secondary_color
- show_hero
- show_categories
- show_contact
- instagram
- facebook
- tiktok

The easiest development workflow is to use a fresh V1.3 database while we are still building the system.

## Recommended next step

V1.4 can add a real order-management workflow:
Customer submits the WhatsApp order -> order is also stored in MySQL -> business receives an order record -> admin can mark it Pending, Confirmed, Ready, Completed or Cancelled.

That gives the business an actual back-office order history instead of relying only on WhatsApp chat history.


# Version 1.5 — Order Management

V1.4 turns the WhatsApp checkout into a real order workflow.

## New features

- Every checkout creates an order in MySQL before WhatsApp opens
- Server validates product availability, quantities and prices
- Unique order numbers such as UG-260813-0001
- Order items are stored as snapshots so later price changes do not rewrite history
- Admin Orders dashboard
- Order status workflow: Pending → Confirmed → Preparing → Ready → Completed
- Cancelled status
- Order filters and status counters
- Order detail view
- Customer phone and fulfilment information
- WhatsApp customer button from order detail
- Dashboard order count and order-value statistics

## Important

V1.4 includes a corrected fresh-install `database.sql`. If you already have a V1.3 database, do not simply import the whole file over it. Create the `orders` and `order_items` tables manually or use a fresh development database.

## Next recommended version

V1.5 can introduce multi-business / SaaS architecture: business accounts, unique store URLs, separate admin areas, onboarding, subscription-ready structure and per-business branding.
\n\n# Version 1.5 — Multi-business / SaaS foundation\n\nV1.5 turns the single-store build into a multi-business architecture.\n\n## New capabilities\n\n- Business onboarding at `onboarding.php`\n- Each business receives a unique slug\n- Public store links use `index.html?store=your-slug`\n- Each admin account is attached to exactly one business\n- Admin API requests are automatically scoped to the logged-in business\n- Products, categories, settings and orders are isolated by business\n- Orders submitted from a public store are stored against that business\n- Business owner can open their own storefront directly from the dashboard\n- New stores start with a small set of starter categories\n\n## Creating another business\n\n1. Open `onboarding.php`.\n2. Enter the business details and owner login.\n3. Sign in through `admin/login.php`.\n4. The owner manages only their own products, orders and storefront settings.\n5. Share the generated store link, for example `index.html?store=glow-beauty`.\n\n## Architecture\n\n`businesses` is now the tenant table. `admins`, `products`, `categories` and `orders` all point back to a business. The public API resolves a store by its slug, while the admin API resolves the business from the authenticated session.\n\n## Next version recommendation\n\nV1.6 should add a platform owner / super-admin layer, store analytics, business account management, subscription-ready fields and a proper platform dashboard.\n

# Version 1.6 — Platform Owner Dashboard

V1.6 adds the platform-control layer above individual business accounts.

## Platform owner
Open:
- `/platform/setup.php` once to create the platform owner
- Delete `setup.php` after setup
- `/platform/login.php` for the platform dashboard

## Platform capabilities
- Platform-wide business count
- Active/suspended store count
- Orders today
- Platform GMV
- Plan distribution
- Business search and filters
- View individual business metrics
- Activate/suspend stores
- Change Free / Pro / Premium plan
- Platform activity/audit log

## Database
Import the updated `database.sql` for a fresh install. For an existing V1.5 database, run the V1.6 migration section from that file if your MySQL version supports `ADD COLUMN IF NOT EXISTS`; otherwise add the listed columns manually.

The platform owner password is stored using PHP's `password_hash()` and is never stored as plaintext.

## Important
This is still a development-stage SaaS foundation. Before production use, add CSRF protection, rate limiting, stronger role/permission controls, audit hardening, secure cookie settings, backups, error logging and payment/subscription infrastructure.


# Version 1.7 — Subscription Architecture (No Payments Yet)

V1.7 adds the subscription layer without connecting a payment gateway.

## Included
- Free / Pro / Premium plan catalogue
- Monthly plan pricing stored in MySQL
- Product/category limits stored per plan
- Feature flags for analytics, custom branding, advanced builder and priority support
- Business subscription records with start/renewal dates
- Platform owner can assign a plan manually
- Platform dashboard shows configured monthly plan value
- Subscription information appears in the business management modal
- Existing V1.6 platform status controls remain

## Important
No payment gateway, card processing, EFT verification or recurring billing is active in V1.7.
The plan value shown in the dashboard is **configured subscription value**, not money actually collected.

This lets us build and test entitlements first. A future version can connect a South African payment provider without redesigning the subscription data model.

## Database
Import the updated `database.sql`. It creates:
- `subscription_plans`
- `business_subscriptions`

The existing V1.6 tables remain intact.

## Suggested next phase
V1.8 can enforce plan limits across the business dashboard:
- Free: 25 products / 5 categories
- Pro: 250 products / 20 categories
- Premium: unlimited products/categories

It can also add feature-lock UI so businesses can see which features belong to their plan before payment integration is added.


# Version 1.8 — Entitlements & Feature Locks

V1.8 turns subscription plans into actual platform rules.

## Enforced limits
- Free: 25 products, 5 categories
- Pro: 250 products, 20 categories
- Premium: unlimited products/categories

## Feature flags
- Analytics
- Custom branding
- Advanced Store Builder
- Priority Support

## New
- Central entitlement helper
- Server-side product/category limit enforcement where compatible with existing API files
- Subscription/entitlement API
- Platform owner can inspect business usage and feature access
- Business plan page at `/plan.php?business_id=...`

## Payments
Still intentionally disabled. No gateway is connected in V1.8.


# Version 1.9 — Business Analytics

V1.9 adds first-party store analytics for Pro and Premium businesses.

## Metrics
- Storefront views
- Unique visitors
- Product views
- Add-to-cart events
- WhatsApp clicks
- Orders
- Completed orders
- Products sold
- Revenue
- Average order value
- Top-selling products
- Daily traffic series

## Access
Analytics uses the existing subscription entitlement system:
- Free: locked
- Pro: enabled
- Premium: enabled

## Architecture
Analytics data is stored locally in MySQL. No external analytics service is required.

## Payment status
Payment gateway integration remains intentionally disabled.


# Version 2.0 — Customer Storefront Experience

V2.0 is a major customer-facing milestone.

## Included
- Public business storefront
- Product search
- Responsive product grid
- Product details
- Local cart per business
- Quantity controls
- Customer name/phone/note collection
- Server-side order validation
- Order reference generation
- WhatsApp order message generation
- Storefront order records
- Storefront order item records
- Basic business-side storefront order list
- Analytics event tracking for storefront views, add-to-cart and WhatsApp clicks

## Payment
No online payment is processed. Orders are created as pending and then sent to WhatsApp.

## Store URL
The storefront is available through:
`/store/index.php?store=BUSINESS_SLUG`

Use the existing business slug from the platform/business records.
