# Laravel Hotel Booking (`Laravel-lab`)

A Laravel 13 hotel booking and management application featuring role-based access control (`admin`, `owner`, `seller`, `customer`), room type and service management, a complete booking approval workflow, a contact form stored in MySQL, and Gmail SMTP email notifications.

## Tech Stack

- **PHP** `^8.3`
- **Laravel** `^13.17` (`laravel/ui` authentication scaffolding)
- **Database**: MySQL (`laraa3` in `.env`)
- **Frontend**: Blade + Bootstrap 5 (Hotelier theme)
- **Mail**: Laravel Mail with Gmail SMTP (or `log` driver for local testing)

## Features

- **Authentication**: Register, Login, Logout, Email Verification (`MustVerifyEmail`), and Password Reset (`Auth::routes(['verify' => true])`).
- **Role-Based Access Control (`role` middleware)**:
  - `admin`: Full access to services, all room types, saved contact messages, and all bookings (approve, decline, cancel).
  - `owner` / `seller`: Manage their own room types and view, approve, or decline bookings for their properties.
  - `customer`: Browse pages, submit contact messages, create bookings, view their own bookings, and cancel pending/approved bookings.
- **Booking Workflow**: Server-side total price calculation (`nights * room_type.price`), status lifecycle (`pending` → `approved` / `declined` / `cancelled`), and automated emails.
- **Contact Form**: Validates `name`, `email`, `subject`, and `message`, stores submissions in `contact_messages`, notifies owner and admin (with `Reply-To` set to the sender), and sends a confirmation email to the sender.
- **Email Notifications**: Reusable HTML mailables for booking status updates, contact messages, welcome emails, and new user registration alerts.

## Setup Instructions

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

> Make sure your MySQL database (`DB_DATABASE=laraa3` in `.env`) is running before running `php artisan migrate`.

## Gmail SMTP Configuration

Store all SMTP credentials **only in `.env`** (which is ignored by Git). Never commit or expose real credentials or App Passwords.

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-gmail@gmail.com
MAIL_PASSWORD=your-16-char-google-app-password
MAIL_FROM_ADDRESS="your-gmail@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
OWNER_EMAIL=owner-email@gmail.com
```

Notes:
- Use a **Google App Password** (16 characters, no spaces), not your regular Gmail password.
- For quick offline testing without sending real emails, set `MAIL_MAILER=log` and inspect `storage/logs/laravel.log`.
- If `OWNER_EMAIL` is left blank, owner notifications fall back to users with role `owner` (or `seller` if no `owner` exists).
- After editing `.env`, clear cached configuration:

```bash
php artisan config:clear
```

## Roles & Permissions

| Route / Action | `admin` | `owner` / `seller` | `customer` |
|---|---|---|---|
| `/`, `/services`, `/contact` | Public | Public | Public |
| `/backend/services/*` | Allowed | `403` | `403` |
| `/backend/contacts` | Allowed | `403` | `403` |
| `/backend/room-types/*` | All room types | Own room types | `403` |
| `/bookings` (view) | All bookings | Own property bookings | Own bookings |
| `POST /bookings` | Allowed | Allowed | Allowed |
| `PATCH /bookings/{booking}/approve` | Any pending | Own property pending | `403` |
| `PATCH /bookings/{booking}/decline` | Any pending | Own property pending | `403` |
| `PATCH /bookings/{booking}/cancel` | Any pending/approved | Own booking only | Own pending/approved |

## Seeded Accounts (`DatabaseSeeder`)

> Local development/demo accounts only — change passwords before any real deployment.

| ID | Name | Email | Role |
|---:|------|-------|------|
| 1 | `heng` | `john@gmail.com` | `admin` |
| 2 | `dy` | `david@gmail.com` | `seller` |
| 3 | `thoung` | `mary@gmail.com` | `customer` |
| — | `brononame` | `brononame456@gmail.com` | `admin` |

*(Seeded password in `database/seeders/DatabaseSeeder.php`: `123456789`.)*

## Email Notification Flow

### Bookings (`BookingController`)
- **Booking Created (`store`)** — saved with status `pending`:
  - Sends booking confirmation email to **customer**
  - Sends new booking request email to **property owner** (`roomType->owner->email`, falling back to `User::ownerEmails()->first()`)
  - Sends new booking alert email to all **admins** (deduplicated)
- **Booking Approved (`approve`)** → status `approved`:
  - Sends approval email to **customer**
- **Booking Declined (`decline`)** → status `declined`:
  - Sends decline email to **customer**
- **Booking Cancelled (`cancel`)** → status `cancelled`:
  - Sends cancellation email to **property owner**
  - Sends cancellation email to all **admins** (deduplicated)

### Registration & Auth
- **New User Registered (`Registered` event)**:
  - Sends email verification notification to the new user (`SendEmailVerificationNotification`)
  - Sends welcome email to the new user (`SendNewUserNotifications`)
  - Sends new user alert to **admins** and **owner** (`SendNewUserNotifications`)
- **Password Reset**: Handled by Laravel's built-in `password.*` routes via the configured mailer.

### Contact Form (`ContactController`)
- **Message Submitted (`POST /contact`)**:
  - Saved to `contact_messages` table
  - Sends notification email to **owner** and **admins** (`Reply-To` set to sender)
  - Sends confirmation email to the **sender**

## Key Routes

| Method | URI | Name | Middleware | Action |
|---|---|---|---|---|
| `GET` | `/` | `pages.home` | `web` | Home page |
| `GET` | `/services` | `pages.services` | `web` | Public services page |
| `GET` | `/contact` | `contact.create` | `web` | Contact form |
| `POST` | `/contact` | `contact.store` | `web` | Submit contact message |
| `GET` | `/bookings` | `bookings.index` | `auth` | Booking form & reservations list |
| `POST` | `/bookings` | `bookings.store` | `auth` | Create booking |
| `PATCH` | `/bookings/{booking}/approve` | `bookings.approve` | `auth` | Approve booking |
| `PATCH` | `/bookings/{booking}/decline` | `bookings.decline` | `auth` | Decline booking |
| `PATCH` | `/bookings/{booking}/cancel` | `bookings.cancel` | `auth` | Cancel booking |
| `GET` | `/backend/room-types` | `room-types.index` | `auth`, `role:admin,owner,seller` | List room types |
| `GET` | `/backend/room-types/create` | `room-types.create` | `auth`, `role:admin,owner,seller` | New room type form |
| `POST` | `/backend/room-types` | `room-types.store` | `auth`, `role:admin,owner,seller` | Store room type |
| `RESOURCE` | `/backend/services` | `services.*` | `auth`, `role:admin` | Manage services |
| `GET` | `/backend/contacts` | `contacts.index` | `auth`, `role:admin` | View contact messages |

## Project Highlights

- **Models**: `app/Models/User.php`, `app/Models/RoomType.php`, `app/Models/Room.php`, `app/Models/Booking.php`, `app/Models/Service.php`, `app/Models/ContactMessage.php`
- **Middleware**: `app/Http/Middleware/EnsureUserHasRole.php` (aliased as `role` in `bootstrap/app.php`)
- **Controllers**: `app/Http/Controllers/BookingController.php`, `app/Http/Controllers/ContactController.php`, `app/Http/Controllers/Backend/RoomTypeController.php`, `app/Http/Controllers/Backend/ServiceController.php`
- **Mailables & Listener**:
  - `app/Mail/BookingStatusMail.php` → `resources/views/emails/booking_status.blade.php`
  - `app/Mail/ContactMessageMail.php` → `resources/views/emails/contact_message.blade.php`
  - `app/Mail/WebsiteNotificationMail.php` → `resources/views/emails/website_notification.blade.php`
  - `app/Listeners/SendNewUserNotifications.php`
- **Views**: `resources/views/bookings/index.blade.php`, `resources/views/pages/contact.blade.php`, `resources/views/backend/contacts/index.blade.php`, `resources/views/layouts/app.blade.php`

## Database Migrations

Key migrations added for this feature (existing `room_types` and `rooms` migrations were kept intact without duplication):

- `2026_12_26_071328_add_role_to_users_table.php`
- `2026_12_26_071337_create_bookings_table.php`
- `2026_12_26_072302_add_owner_id_to_room_types_table.php`
- `2026_12_26_072920_allow_seller_role_on_users_table.php`
- `2026_12_26_074733_create_contact_messages_table.php`

## Formatting & Tests

Format modified PHP files with Laravel Pint:

```bash
vendor/bin/pint --dirty
```

Feature tests for the booking workflow are located in `tests/Feature/BookingTest.php`. If `phpunit/phpunit` is not installed yet in your environment, install it first:

```bash
composer require --dev phpunit/phpunit
php artisan test --filter=BookingTest
```

## License

This project uses the [Laravel framework](https://laravel.com), open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
