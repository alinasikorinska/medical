<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use App\Http\Controllers\HomeController; // <--- CRITICAL IMPORT
use App\Http\Controllers\AuthController; 
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\SuperAdminController;




// Homepage
Route::get('/', [HomeController::class, 'index'])->name('home');

// Login Page
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
// ... existing routes
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
// Register Page
Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::get('/email/verify', function () {
    if (auth()->check() && auth()->user()->hasVerifiedEmail()) {
        $role = auth()->user()->role;
        if ($role === 'super-admin') {
            return redirect()->route('superadmin.dashboard');
        }
        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        if ($role === 'doctor') {
            return redirect()->route('doctor.dashboard');
        }
        return redirect()->route('dashboard');
    }
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    $role = $request->user()->role;
    if ($role === 'super-admin') {
        return redirect()->route('superadmin.dashboard')->with('success', 'Email verified successfully.');
    }
    if ($role === 'admin') {
        return redirect()->route('admin.dashboard')->with('success', 'Email verified successfully.');
    }
    if ($role === 'doctor') {
        return redirect()->route('doctor.dashboard')->with('success', 'Email verified successfully.');
    }
    return redirect()->route('dashboard')->with('success', 'Email verified successfully.');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', function (Request $request) {
    if ($request->user()->hasVerifiedEmail()) {
        return redirect()->route('dashboard');
    }
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'Verification link sent.');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// The logic route
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
// Dummy Dashboard (So the button in the header works)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');
Route::post('/dashboard/profile', [DashboardController::class, 'updateProfile'])
    ->middleware(['auth'])
    ->name('dashboard.profile.update');

Route::get('/doctor/{id}', [HomeController::class, 'showDoctor'])->name('doctor.profile');
Route::post('/doctor/{id}/review', [ReviewController::class, 'store'])
    ->name('reviews.store')
    ->middleware('auth');
Route::post('/reviews/{review}/status', [ReviewController::class, 'updateStatus'])
    ->name('reviews.status')
    ->middleware('auth');
Route::post('/reviews/{review}/delete', [ReviewController::class, 'destroy'])
    ->name('reviews.delete')
    ->middleware('auth');


Route::post('/doctor/{doctor}/book', [AppointmentController::class, 'store'])->name('appointments.book');
Route::get('/doctors/{doctor}/slots', [AppointmentController::class, 'getAvailableSlots']);

Route::post('/contact-send', [ContactController::class, 'send'])->name('contact.send');

Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
    ->name('appointments.cancel')
    ->middleware('auth');


Route::post('/messages', [MessageController::class, 'store'])->middleware('auth')->name('messages.store');
Route::get('/messages/fetch', [MessageController::class, 'fetch'])->middleware('auth')->name('messages.fetch');
Route::get('/messages/fetch/{ticket}', [MessageController::class, 'fetch'])->middleware('auth')->name('messages.fetch.ticket');
Route::get('/tickets/{ticket}/thread', [MessageController::class, 'thread'])->middleware('auth')->name('tickets.thread');
Route::post('/tickets/{ticket}/close', [MessageController::class, 'closeTicket'])->middleware('auth')->name('tickets.close');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // The main dashboard
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/profile', [AdminController::class, 'profile'])->name('profile');
    Route::post('/profile', [AdminController::class, 'updateProfile'])->name('profile.update');
    
    // Message/Ticket Management
    Route::get('/messages', [AdminController::class, 'messages'])->name('messages');
    Route::post('/tickets/{ticket}/assign', [AdminController::class, 'assign'])->name('messages.assign');
    Route::post('/tickets/{ticket}/unassign', [AdminController::class, 'unassign'])->name('messages.unassign');
    Route::post('/tickets/{ticket}/reply', [AdminController::class, 'reply'])->name('messages.reply');
    Route::post('/tickets/{ticket}/close', [AdminController::class, 'closeTicket'])->name('messages.close');
    
    // Appointment Management
    Route::get('/appointments', [AdminController::class, 'appointments'])->name('appointments');
    Route::post('/appointments', [AdminController::class, 'storeAppointment'])->name('appointments.store');
    Route::post('/appointments/bulk-delete', [AdminController::class, 'bulkDeleteAppointments'])->name('appointments.bulk-delete');
    Route::post('/appointments/{appointment}/delete', [AdminController::class, 'deleteAppointment'])->name('appointments.delete');
    Route::post('/appointments/{appointment}', [AdminController::class, 'updateAppointment'])->name('appointments.update');
});

Route::middleware(['auth', 'superadmin'])->prefix('super-admin')->name('superadmin.')->group(function () {
    Route::get('/dashboard', [SuperAdminController::class, 'index'])->name('dashboard');
    Route::get('/doctors', [SuperAdminController::class, 'doctors'])->name('doctors');
    Route::post('/doctors', [SuperAdminController::class, 'storeDoctor'])->name('doctors.store');
    Route::post('/doctors/{doctor}', [SuperAdminController::class, 'updateDoctor'])->name('doctors.update');
    Route::post('/doctors/{doctor}/delete', [SuperAdminController::class, 'deleteDoctor'])->name('doctors.delete');
    Route::get('/admins', [SuperAdminController::class, 'admins'])->name('admins');
    Route::post('/admins', [SuperAdminController::class, 'storeAdmin'])->name('admins.store');
    Route::post('/admins/{admin}', [SuperAdminController::class, 'updateAdmin'])->name('admins.update');
    Route::post('/admins/{admin}/delete', [SuperAdminController::class, 'deleteAdmin'])->name('admins.delete');
    Route::get('/time-off', [SuperAdminController::class, 'timeOffRequests'])->name('timeoff');
    Route::post('/time-off/{timeOff}/status', [SuperAdminController::class, 'updateTimeOffStatus'])->name('timeoff.status');
    Route::get('/settings', [SuperAdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
    Route::get('/profile', [SuperAdminController::class, 'profile'])->name('profile');
    Route::post('/profile', [SuperAdminController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware(['auth', 'doctor'])->prefix('doctor-panel')->name('doctor.')->group(function () {
    Route::get('/dashboard', [DoctorController::class, 'index'])->name('dashboard');
    Route::get('/profile', [DoctorController::class, 'profile'])->name('settings');
    Route::post('/profile', [DoctorController::class, 'updateProfile'])->name('settings.update');
    Route::post('/time-off', [DoctorController::class, 'storeTimeOff'])->name('timeoff.store');
    Route::post('/appointments/{appointment}/comment', [DoctorController::class, 'updateComment'])->name('appointments.comment');
});
