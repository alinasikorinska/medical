# MediCare Demo Clinic

A clinic booking and management app built with **Laravel 12** and **PHP 8.2+**. Patients book appointments with doctors, doctors manage their schedule and time off, and admins run appointments and support tickets. It started as a practical project during a PHP/Laravel course and has since gained a feature test suite and fixes for double booking, review abuse and brute-force logins.

<!-- Screenshots: add images to docs/screenshots/ and uncomment these lines.
![Doctor profile with booking form](docs/screenshots/doctor-profile.png)
![Patient dashboard](docs/screenshots/patient-dashboard.png)
![Admin appointments](docs/screenshots/admin-appointments.png)
-->

---

## Features

### Patient
- Register (with a simple captcha), verify email, log in, reset password
- Browse doctor profiles with their specialties and reviews
- Book an appointment from the doctor's live free slots
- Cancel appointments from the personal dashboard
- Leave one review per doctor, after an appointment with them
- Open support tickets and chat with the clinic

### Doctor
- Panel with upcoming appointments
- Add comments to each appointment
- Edit profile, working days and slot length
- Request time off, which removes those slots from booking once approved

### Admin
- Create, reschedule, cancel and bulk-delete appointments
- Filter and sort appointments and tickets
- Assign, reply to and close support tickets
- Moderate reviews (hide or show)

### Super admin
- Manage doctors and admins
- Approve or reject doctor time off
- Edit clinic settings, such as the contact email

### Built-in safeguards
- **No double booking:** a unique database index on `(doctor_id, active_slot)` refuses a second active appointment for the same doctor and time, even when two requests arrive together. Cancelled appointments free the slot.
- **Review rules:** only patients who have had an appointment with the doctor (already happened, not cancelled) can review, only doctors can be reviewed, and each patient can review a doctor once, backed by a unique index.
- **Rate limits:** 5 login attempts a minute per email, 5 bookings a minute, 3 contact messages a minute, 3 new accounts an hour per IP and 5 password reset requests an hour per IP.
- **Role middleware** for the admin, super admin and doctor areas.
- **Email notifications** for bookings, cancellations, updates, prescriptions and time off.

---

## Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Templating | Blade |
| Frontend | Tailwind CSS 4, Alpine.js, Flatpickr, Vite |
| Database | SQLite by default; MySQL or PostgreSQL work too |
| Auth | Laravel's built-in auth with email verification |
| Tests | PHPUnit 11 feature tests |
| File storage | Local `public` disk, or S3 for avatars |

---

## Getting started

You need PHP 8.2+, Composer, and Node.js 20+.

```bash
git clone https://github.com/alinasikorinska/medical.git
cd medical

composer install
npm install

cp .env.example .env
php artisan key:generate
```

The default `.env` uses SQLite. Create the database file, then run the migrations with demo data:

```bash
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

Start the app:

```bash
composer run dev
```

That runs the web server, queue worker, log viewer and Vite together. Open http://localhost:8000.

Emails are written to `storage/logs/laravel.log` by default (`MAIL_MAILER=log`), so you can read verification and booking emails there without a mail server.

### Using MySQL instead

Change these lines in `.env`, create the database, then run `php artisan migrate --seed`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=medical
DB_USERNAME=root
DB_PASSWORD=
```

---

## Deploying a live demo (Render)

The repo includes a `Dockerfile` (PHP 8.3 FPM + nginx) and `docker/start.sh`, which creates a fresh SQLite database and seeds the demo data each time the container starts. On Render's free plan that means every wake-up starts from a clean demo.

1. On Render, choose **New > Web Service** and connect this repo.
2. Pick **Docker** as the language and the **Free** instance type.
3. Add these environment variables:

| Variable | Value |
|---|---|
| `APP_KEY` | output of `php artisan key:generate --show` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | your Render address, such as `https://medical-xxxx.onrender.com` |
| `DB_CONNECTION` | `sqlite` |
| `MAIL_MAILER` | `log` |

Free services sleep after 15 minutes without visitors and take about a minute to wake, and the demo data resets each time.

---

## Demo accounts

The seeder creates these accounts. All use the password `password123`. They're for local demos only.

| Role | Email |
|---|---|
| Super admin | `superadmin@medical.local` |
| Admin | `admin1@medical.local`, `admin2@medical.local` |
| Doctor | `doctor1@medical.local`, `doctor2@medical.local`, `doctor3@medical.local` |
| Patient | `patient1@medical.local`, `patient2@medical.local`, `patient3@medical.local` |

It also adds specialties, a few appointments and sample reviews, one of them hidden to show moderation.

---

## Running the tests

```bash
php artisan test
```

Tests use an in-memory SQLite database, so they don't touch your data. They cover:

- **Booking** (`tests/Feature/AppointmentBookingTest.php`): free slots, working hours, time off, booking, validation, cancelling and who may cancel
- **Double booking** (`tests/Feature/DoubleBookingTest.php`): the unique index, including a replayed race between two bookings
- **Reviews** (`tests/Feature/ReviewTest.php`): who can review whom, only after a visit, and once only
- **Rate limits** (`tests/Feature/RateLimitTest.php`): login, booking, the contact form, registration and password reset
- **Authorization** (`tests/Feature/AuthorizationTest.php`): which role can do what, from the policies in `app/Policies` and the panel middleware
- **Forms** (`tests/Feature/FormRequestTest.php`): the rules and messages in `app/Http/Requests`

---

## Project structure

```
app/
├── Http/Controllers/
│   ├── AuthController.php         # Registration, login, password reset
│   ├── AppointmentController.php  # Booking, free slots, cancelling
│   ├── DashboardController.php    # Patient dashboard
│   ├── DoctorController.php       # Doctor panel and time off
│   ├── AdminController.php        # Appointments and tickets
│   ├── SuperAdminController.php   # Doctors, admins, time off, settings
│   ├── MessageController.php      # Support ticket chat
│   ├── ReviewController.php       # Reviews and moderation
│   └── ContactController.php      # Contact form
├── Http/Middleware/               # Admin, SuperAdmin and Doctor role checks
├── Mail/                          # Notification emails
├── Models/                        # User, DoctorProfile, Appointment, Review, Ticket...
├── Providers/AppServiceProvider.php  # Rate limiters and shared settings
└── Services/DoctorAvailabilityService.php  # Free slot calculation
```

---

## Status

Demo project, not deployed. Built to learn Laravel and to work through real-world concerns like availability, roles, race conditions and testing.
