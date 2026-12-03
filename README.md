# Event venue booking: a booking system for community centres and convention halls

[![tests](https://github.com/DImtiaz/event-venue-booking/actions/workflows/tests.yml/badge.svg)](https://github.com/DImtiaz/event-venue-booking/actions/workflows/tests.yml)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![React + TypeScript](https://img.shields.io/badge/React-TypeScript-3178C6?logo=typescript&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-v3-9553E9)
![Tailwind + shadcn/ui](https://img.shields.io/badge/Tailwind-shadcn%2Fui-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL 8](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Pest](https://img.shields.io/badge/tests-Pest-F28D1A)

Most community centres and convention halls in Bangladesh still take bookings in a paper diary and over the phone. Two staff members promise the same Friday dinner slot to two families. Advances are written on loose receipts. Nobody notices that a customer still owes ৳80,000 until the wedding is over. This app replaces the diary. Each hall, date and shift can be booked once and only once. Every taka received is recorded against a booking. The owner sees revenue and dues at a glance, managers run day-to-day bookings from their phones, and customers can check free dates and send an enquiry from the public website.

> **Live demo:** _link to be added_ · resets every night
>
> | Role            | Email               | Password   |
> | --------------- | ------------------- | ---------- |
> | Admin (owner)   | `admin@demo.test`   | `password` |
> | Manager (staff) | `manager@demo.test` | `password` |

![Admin dashboard](docs/screenshots/dashboard-admin.png)

## Features

**Public website** (no login, mobile-first)

- Home page with halls, catering packages and a live availability checker for any date and guest count
- Hall pages with photos, capacity, rent and shift times
- Enquiry form that shows whether the chosen slot is free before sending, protected by rate limiting and a honeypot field

**Bookings**

- Two shifts per hall per day, Lunch and Dinner, or the full day. Shift times can be changed in Settings.
- Status flow: **tentative** (date held without an advance, expires after N days) → **confirmed** (needs an advance) → **completed**, or **cancelled** with a reason and refund amount
- The booking form searches customers by phone and fills in their details, and shows a live price breakdown (hall rent, package per guest, add-ons, VAT, discount)
- Month and list calendar coloured by status and filtered by hall. Click an empty day to start a booking.
- One-click conversion of a public enquiry into a tentative booking

**Money**

- Manual payments by cash, bKash, Nagad, bank or cheque, with transaction references
- Total, paid and due on every booking. Overpayment is blocked unless an admin confirms it.
- Optional instalment plans with overdue instalments highlighted
- PDF money receipt (Bangla and English labels, amount in words in lakh and crore), booking agreement and daily event sheet for staff

**For the owner** (admin only)

- Dashboard with this month's revenue, booked vs free shifts and a 6-month revenue chart
- Reports: bookings, revenue by month, revenue by hall, dues and occupancy per hall, for any date range, exported as CSV or PDF
- Halls, packages, add-ons, staff users and venue settings (name, logo, VAT, hold days, receipt footer, agreement terms)
- Activity log of who created, edited, cancelled or deleted what, and when
- SMS log: confirmation, payment, due-reminder and hold-expiry messages in Bangla. In the demo they are logged, not sent.

**Everywhere**

- English / বাংলা toggle, stored per user, with the Bangla font bundled locally (no Google Fonts)
- Works on phones, where managers do most of their work
- Light and dark mode

## Screenshots

|                                                                                     |                                                                                                                                  |
| ----------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| ![Public home](docs/screenshots/public-home.png) **Public site**                    | ![Availability](docs/screenshots/availability.png) **Live availability**                                                         |
| ![Calendar](docs/screenshots/calendar.png) **Calendar**                             | ![Booking detail](docs/screenshots/booking-detail.png) **Booking detail**                                                        |
| ![Booking form](docs/screenshots/booking-form.png) **Booking form with live price** | ![Reports](docs/screenshots/reports.png) **Reports (admin)**                                                                     |
| ![Bangla](docs/screenshots/dashboard-bangla.png) **বাংলা interface**                  | ![Activity log](docs/screenshots/activity-log.png) **Activity log**                                                              |
| ![Receipt PDF](docs/screenshots/receipt-pdf.png) **Money receipt (PDF)**            | <img src="docs/screenshots/mobile-manager.png" width="260" alt="Manager on a phone"> **Manager on a phone: no revenue anywhere** |

## Tech stack

|                   |                                                                                   |
| ----------------- | --------------------------------------------------------------------------------- |
| Backend           | Laravel 13, PHP 8.3+, MySQL 8                                                     |
| Frontend          | Inertia.js v3, React, TypeScript, Tailwind CSS, shadcn/ui, Wayfinder typed routes |
| Calendar / charts | FullCalendar, Recharts                                                            |
| PDFs              | mPDF with Hind Siliguri (Bangla and Latin) bundled                                |
| Quality           | Pest, Pint, PHPStan, GitHub Actions on every push                                 |

## Architecture notes

### How double booking is prevented

Checking "is this slot free?" in PHP and then inserting is a race: two managers can pass the check at the same moment. The database is the final judge instead.

- Every booking writes one row per shift it occupies into `booking_slots` (`hall_id`, `date`, `shift`, `active_key`).
- A **unique index on `(hall_id, date, shift, active_key)`** guards those rows. `active_key` is `1` while the booking is tentative or confirmed, and `NULL` once it is cancelled or expired. MySQL treats NULLs as distinct, so a cancelled slot keeps its history row and can still be booked again.
- `BookingService` saves the booking and asks `SlotLocker` to hold its slots inside one transaction, retried on deadlock. If a slot insert hits the unique index, the whole transaction rolls back and the form shows a validation error: _"This hall is already booked for Dinner on that date."_
- Tests cover the same slot (rejected), a different shift (allowed), a cancelled slot (re-bookable), and a **concurrency test** (`tests/Concurrency`) that forks two processes to race for one slot and checks exactly one wins. It needs MySQL, so it runs in CI against a real MySQL service and is skipped on SQLite.

### Price snapshot

`BookingPriceCalculator` is the single place prices are worked out:
`hall rent × shifts + package price × guests + add-ons + VAT − discount`.
The full breakdown is stored as JSON on the booking, and each add-on keeps its price at the time of booking. Raising the package price next month never changes an old booking's total, receipt or agreement.

### Role enforcement

There are two staff roles, enforced on the server and again in the UI:

- **Gates and policies** (`admin`, `view-revenue`, `BookingPolicy`, `PaymentPolicy`) guard every controller. Admin-only routes sit in `routes/admin.php` behind `can:admin`, so a manager gets a 403 even with a hand-typed URL.
- **Money totals never leave the server for managers.** Controllers add revenue props only when `view-revenue` passes. Tests assert the keys are _absent_ from a manager's Inertia payload, not just hidden in React.
- The sidebar and buttons read the shared `auth.can` flags to hide what the user cannot use.

### Other decisions

- **Business logic lives in services and actions** (`BookingService`, `PaymentService`, `BookingStatusService`, `ReportService`, `SmsNotifier`…). Controllers only validate (Form Requests), authorise and render.
- **SMS behind an interface.** `SmsDriver` has one implementation, `LogSmsDriver`, which writes to `sms_logs`. A real gateway is one new class and a one-line binding.
- **Scheduled jobs:** `bookings:expire-holds` (hourly) releases holds whose time ran out, `bookings:due-reminders` (daily) texts customers three days before an event that still owes money, and `demo:reset` (nightly, demo only) reseeds the data.
- **Every page's props are typed** in TypeScript, with no `any`. Routes are generated as typed functions by Wayfinder.

## Local setup

Requirements: PHP 8.3+, Composer, Node 22+, MySQL 8.

```bash
git clone git@github.com:DImtiaz/event-venue-booking.git
cd event-venue-booking

cp .env.example .env          # then set DB_* for your MySQL
composer install
npm install
php artisan key:generate
php artisan migrate --seed    # 3 halls, 40 customers, ~60 bookings, ~100 payments
php artisan storage:link

composer run dev              # app server and Vite together → http://localhost:8000
```

Sign in with `admin@demo.test` or `manager@demo.test`, password `password`. The credentials also appear on the login page while `APP_DEMO=true`.

For the scheduled jobs in production, add the usual cron entry:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

### Tests and checks

```bash
php artisan test               # Pest feature and unit tests
vendor/bin/pint --test         # code style
composer types:check           # PHPStan
npm run check && npm run types:check
```

### Useful environment flags

| Variable       | Default      |                                                                               |
| -------------- | ------------ | ----------------------------------------------------------------------------- |
| `APP_DEMO`     | `true`       | Shows demo credentials on the login page and enables the nightly `demo:reset` |
| `SMS_LOCALE`   | `bn`         | Language of customer SMS messages (`bn` or `en`)                              |
| `APP_TIMEZONE` | `Asia/Dhaka` | All dates and shift times                                                     |

## Licence

MIT. The venue, its address and every customer in the seed data are fictional.
