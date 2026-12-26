# How the Hotel Booking & Email System Works (`process.md`)

This document explains the complete end-to-end flow of **Laravel-lab**, covering authentication, roles & permissions, room types, bookings, contact messages, database relationships, and Gmail SMTP email notifications.

---

## 1. High-Level Architecture

```mermaid
flowchart TD
    Visitor["Visitor / Customer"] --> PublicPages["Public Pages (/, /services, /contact)"]
    Visitor --> Auth["Auth (Register / Login / Verify / Reset Password)"]
    Auth -->|"Registered event"| RegFlow["Verification Email + Welcome Email + Admin/Owner Alert"]
    Visitor -->|"POST /contact"| ContactFlow["Validate -> Save contact_messages -> Email Owner, Admin & Sender"]

    Auth --> BookingPage["GET /bookings (auth)"]
    BookingPage -->|"POST /bookings"| Store["Save pending booking -> Email Customer, Owner & Admins"]
    BookingPage -->|"PATCH /bookings/{id}/approve"| Approve["Owner/Admin -> approved -> Email Customer"]
    BookingPage -->|"PATCH /bookings/{id}/decline"| Decline["Owner/Admin -> declined -> Email Customer"]
    BookingPage -->|"PATCH /bookings/{id}/cancel"| Cancel["Customer/Admin -> cancelled -> Email Owner & Admins"]

    Admin["Admin (role:admin)"] --> Services["/backend/services/*"]
    Admin --> Contacts["/backend/contacts"]
    Admin --> RoomTypes["/backend/room-types/* (all)"]
    Owner["Owner / Seller (role:admin,owner,seller)"] --> RoomTypesOwn["/backend/room-types/* (own)"]
```

---

## 2. Database Schema & Relationships

| Table | Key Columns | Relationship |
|---|---|---|
| `users` | `id`, `name`, `email`, `password`, `email_verified_at`, `role` (`admin`, `owner`, `seller`, `customer`; default `customer`) | `hasMany(Booking)`, `hasMany(RoomType, 'owner_id')` |
| `room_types` | `id`, `owner_id` (nullable FK → `users`), `title`, `thumbnail`, `price`, `star`, `accessories` (JSON), `description`, soft deletes | `belongsTo(User, 'owner_id')`, `hasMany(Room)`, `hasMany(Booking)` |
| `rooms` | `id`, `room_type_id`, `title`, `floor`, soft deletes | `belongsTo(RoomType)` |
| `bookings` | `id`, `user_id` (FK → `users`), `room_type_id` (FK → `room_types`), `check_in`, `check_out`, `total_price` (`decimal(10,2)`), `status` (default `pending`) | `belongsTo(User)`, `belongsTo(RoomType)` |
| `services` | `id`, `icon`, `title`, `description` | Publicly displayed on `/services`; managed by `admin` |
| `contact_messages` | `id`, `name`, `email`, `subject`, `message`, timestamps | Stored on `POST /contact`; viewed by `admin` at `/backend/contacts` |

---

## 3. Roles & Permissions Process

Role checks use two layers:
1. **Route middleware** `EnsureUserHasRole` (`app/Http/Middleware/EnsureUserHasRole.php`), registered as `'role'` in `bootstrap/app.php`. Unauthorized users receive HTTP `403`.
2. **Controller-level checks** inside `BookingController` and `RoomTypeController`.

| Role | Helper Method | Capabilities |
|---|---|---|
| `admin` | `$user->isAdmin()` | Manage services, view saved contact messages, manage all room types, view/approve/decline/cancel any booking, receive admin email alerts. |
| `owner` / `seller` | `$user->isOwner()` | Create and view **their own** room types, view bookings for their properties, approve or decline pending bookings for their properties, cancel their own bookings. Blocked (`403`) from `/backend/services` and `/backend/contacts`. |
| `customer` | `$user->isCustomer()` | Browse public pages, submit contact form, create bookings, view **their own** bookings, cancel their own pending/approved bookings. Blocked (`403`) from `/backend/services`, `/backend/room-types`, and `/backend/contacts`. |

### Navbar Visibility (`resources/views/layouts/app.blade.php`)
- `Home`, `Services`, `Bookings`, and `Contact` are visible in the navigation bar.
- `Manage Services` and `Messages` appear **only** when logged in as `admin`.
- `Manage Rooms` appears **only** for `admin`, `owner`, and `seller`.
- Authenticated users see their name, role, and a `Logout` button; guests see `Login` and `Register`.

---

## 4. Booking Process Step by Step

### A. Create Booking (`POST /bookings` → `BookingController@store`)
1. User must be authenticated (`auth` middleware).
2. Request is validated:
   - `room_type_id`: required, must exist in `room_types`
   - `check_in`: required date, today or later
   - `check_out`: required date, strictly after `check_in`
3. Total price is calculated **on the server** (client values are not trusted):
   ```text
   nights = check_in.diffInDays(check_out)
   total_price = nights × room_type.price
   ```
4. Booking is saved with `user_id = auth()->id()` and `status = 'pending'`.
5. Emails are sent using `BookingStatusMail` (`emails.booking_status`), deduplicated so nobody receives duplicate emails for the same booking:
   - **Customer** → Booking confirmation (*pending approval*)
   - **Property Owner** (`roomType->owner->email`, fallback `User::ownerEmails()->first()`) → New booking request
   - **All Admins** (`User::adminEmails()`) → New booking alert
6. Redirects to `/bookings` with a success flash message.

### B. Approve Booking (`PATCH /bookings/{booking}/approve` → `BookingController@approve`)
1. Checks authorization: actor must be an `admin` **or** the `owner_id` of the booking's `room_type` (otherwise `403`).
2. Checks state: booking status must currently be `pending`.
3. Updates `status` to `approved`.
4. Sends `BookingStatusMail` (**Booking Approved**) to the **customer only**.
5. Redirects to `/bookings` with a success flash message.

### C. Decline Booking (`PATCH /bookings/{booking}/decline` → `BookingController@decline`)
1. Checks authorization: actor must be an `admin` **or** the `owner_id` of the booking's `room_type` (otherwise `403`).
2. Checks state: booking status must currently be `pending`.
3. Updates `status` to `declined`.
4. Sends `BookingStatusMail` (**Booking Declined**) to the **customer only**.
5. Redirects to `/bookings` with a success flash message.

### D. Cancel Booking (`PATCH /bookings/{booking}/cancel` → `BookingController@cancel`)
1. Checks authorization: actor must be the booking's **customer** (`user_id === auth()->id()`) **or** an `admin` (otherwise `403`).
2. Checks state: booking status must be `pending` or `approved`.
3. Updates `status` to `cancelled`.
4. Sends `BookingStatusMail` (**Booking Cancelled**), deduplicated:
   - **Property Owner** (`roomType->owner->email`, fallback `User::ownerEmails()->first()`)
   - **All Admins** (`User::adminEmails()`)
5. Redirects to `/bookings` with a success flash message.

### Booking Status Transitions

```mermaid
stateDiagram-v2
    [*] --> pending: POST /bookings (Customer/User)
    pending --> approved: PATCH /approve (Owner/Admin)
    pending --> declined: PATCH /decline (Owner/Admin)
    pending --> cancelled: PATCH /cancel (Customer/Admin)
    approved --> cancelled: PATCH /cancel (Customer/Admin)
```

> In the UI (`resources/views/bookings/index.blade.php`), every action button is a `<form method="POST">` using `@csrf` and `@method('PATCH')`.

---

## 5. Authentication & Registration Email Process

- `User` implements `MustVerifyEmail`, and `routes/web.php` registers `Auth::routes(['verify' => true])`.
- When a new user registers, Laravel fires `Illuminate\Auth\Events\Registered`, triggering two listeners:
  1. `SendEmailVerificationNotification` (built-in) — sends the verification link email to unverified users.
  2. `SendNewUserNotifications` (`app/Listeners/SendNewUserNotifications.php`) — sends:
     - **Welcome email** (`WebsiteNotificationMail`) to the new user
     - **New user registration alert** (`WebsiteNotificationMail`) to all unique admin and owner emails
- Password reset uses Laravel's built-in `password.request`, `password.email`, `password.reset`, and `password.update` routes via the configured mailer.

---

## 6. Contact Form Process

1. Visitor opens `GET /contact` (`resources/views/pages/contact.blade.php`).
2. Submitting `POST /contact` calls `ContactController@store`:
   - Validates `name`, `email`, `subject`, and `message`.
   - Saves the submission to the `contact_messages` table (`ContactMessage`).
   - Sends `ContactMessageMail` (`emails.contact_message`) to all unique **owner** and **admin** emails (`Reply-To` set to the sender's name and email).
   - Sends a confirmation `ContactMessageMail` to the **sender**.
   - Redirects back to `/contact` with a success flash message.
3. Admins view all saved messages at `GET /backend/contacts` (`resources/views/backend/contacts/index.blade.php`).

---

## 7. Email Recipient Resolution & Gmail SMTP

### How Recipients Are Chosen (`app/Models/User.php`)
- `User::adminEmails()` → unique, lowercased emails of all users where `role = 'admin'`.
- `User::ownerEmails()` → `config('mail.owner_email')` (from `OWNER_EMAIL` in `.env`) merged with users where `role = 'owner'` (falls back to `role = 'seller'` only if both are empty).

### Mail Configuration (`.env` & `config/mail.php`)
- All credentials live exclusively in `.env` (git-ignored) — never hardcoded in source files or documentation:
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
- `config/mail.php` safely falls back for the `From` header (`MAIL_FROM_ADDRESS ?: MAIL_USERNAME ?: 'hello@example.com'`) so an empty `.env` value never causes a missing-`From` crash.
- Run `php artisan config:clear` after any `.env` change, and restart `php artisan serve` if it is running.
- For offline testing without real SMTP delivery, set `MAIL_MAILER=log` and check `storage/logs/laravel.log`.

---

## 8. File Map

| Layer | Files |
|---|---|
| Models | `app/Models/User.php`, `app/Models/RoomType.php`, `app/Models/Room.php`, `app/Models/Booking.php`, `app/Models/Service.php`, `app/Models/ContactMessage.php` |
| Middleware | `app/Http/Middleware/EnsureUserHasRole.php` (aliased in `bootstrap/app.php`) |
| Controllers | `app/Http/Controllers/BookingController.php`, `app/Http/Controllers/ContactController.php`, `app/Http/Controllers/Backend/RoomTypeController.php`, `app/Http/Controllers/Backend/ServiceController.php` |
| Mailables | `app/Mail/BookingStatusMail.php`, `app/Mail/ContactMessageMail.php`, `app/Mail/WebsiteNotificationMail.php` |
| Listener | `app/Listeners/SendNewUserNotifications.php` |
| Email Views | `resources/views/emails/booking_status.blade.php`, `resources/views/emails/contact_message.blade.php`, `resources/views/emails/website_notification.blade.php` |
| Page Views | `resources/views/layouts/app.blade.php`, `resources/views/pages/index.blade.php`, `resources/views/pages/contact.blade.php`, `resources/views/bookings/index.blade.php`, `resources/views/backend/contacts/index.blade.php` |
| Routes | `routes/web.php` |
| Config | `config/mail.php`, `.env.example` (placeholders only) |
| Seeders | `database/seeders/DatabaseSeeder.php` |
| Tests | `tests/Feature/BookingTest.php` |
