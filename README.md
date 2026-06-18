# MediCare Demo Clinic

A full-featured medical clinic management system built with **Laravel** and **PHP** as a practical project during a PHP/Laravel course. The application covers the complete flow of a clinic — from patient booking to doctor scheduling to admin oversight — across four distinct user roles.

---

## Features

### Patient
- Register, log in, verify email, reset password
- Browse doctor profiles and read reviews
- Book appointments with available time slots
- Cancel appointments from the personal dashboard
- Submit and manage reviews for doctors
- Open support tickets and chat via threaded messaging

### Doctor
- Dedicated doctor panel with appointment overview
- Update profile and add per-appointment comments
- Request time off (reflected in booking availability)

### Admin
- Manage appointments (create, update, bulk delete)
- Handle support tickets: assign, reply, close
- View and update own profile

### Super Admin
- Full doctor and admin management (CRUD)
- Review and approve/reject time-off requests
- Global clinic settings management

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP, Laravel |
| Templating | Blade |
| Frontend | JavaScript, CSS, Vite |
| Auth | Laravel built-in + email verification |
| Database | MySQL (via Eloquent ORM) |

---

## Getting Started

```bash
git clone https://github.com/alinasikorinska/medical.git
cd medical

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure your database credentials in `.env`, then:

```bash
php artisan migrate
npm run dev
php artisan serve
```

---

## Project Structure

```
app/Http/Controllers/
├── AuthController.php        # Registration, login, password reset
├── AppointmentController.php # Booking and slot availability
├── DashboardController.php   # Patient dashboard
├── DoctorController.php      # Doctor panel
├── AdminController.php       # Admin panel
├── SuperAdminController.php  # Super admin panel
├── MessageController.php     # Ticket/messaging system
├── ReviewController.php      # Doctor reviews
└── ContactController.php     # Contact form
```

---

## Status

Demo project — built for learning purposes. Not deployed.
