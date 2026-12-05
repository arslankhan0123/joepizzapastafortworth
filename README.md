# Joe's Pizza, Pasta & Subs - Laravel 13

Online menu and ordering site modelled on joespizzapastafortworth.com.

## Features
- Single-page storefront: hero with live open/closed status, menu (House Favorites carousel + 19 categories, ~150 items), hours, about, contact/directions
- Cart (session based) with live totals: 5% online discount, sales tax, optional delivery fee
- Delivery / pickup toggle with time estimates (30-45 / 15-30 min) and delivery address
- Lunch Entrees only orderable 11:00 AM-3:00 PM; Joe's Lunch Specials also Mon-Fri only (restaurant timezone)
- Checkout (name, phone, email, address, notes), order confirmation page, orders stored in the database
- Orders blocked while the restaurant is closed
- Mobile layout (menu toggle, cart drawer)

## Quick start (Windows)
Start MySQL (XAMPP/Laragon), then double-click `setup.bat`. It creates the `joepizza` database, installs dependencies, migrates + seeds, and starts the server at http://localhost:8000.

## Manual setup (PHP 8.3+, Composer, Node optional)
```bash
composer install
# MySQL: create database "joepizza" first (utf8mb4); credentials are in .env
cp .env.example .env
php artisan key:generate

php artisan migrate --seed
php artisan serve
php artisan test
```
No npm build is needed; CSS and JS are plain files in `public/`.

## Customising
- Menu: edit `database/data/menu.txt`, then `php artisan db:seed --class=MenuSeeder`
- Hours, phone, address, tax, discount, estimates: `config/restaurant.php` / `.env`
- Payment: no card data is collected. Customers pay on pickup/delivery. Add Stripe or similar in `CheckoutController` if you want online payment.
