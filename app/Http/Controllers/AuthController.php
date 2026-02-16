<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showRegisterForm(Request $request)
    {
        $a = random_int(2, 9);
        $b = random_int(1, 9);
        $request->session()->put('register_captcha_answer', (string) ($a + $b));

        return view('auth.register', [
            'captchaA' => $a,
            'captchaB' => $b,
        ]);
    }

    // Handle Registration
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users'],
            'password' => 'required|string|min:8|confirmed',
            'captcha_answer' => 'required|string|max:20',
            'website' => 'nullable|string|max:0',
        ]);

        $expectedCaptcha = (string) $request->session()->get('register_captcha_answer', '');
        if ($expectedCaptcha === '' || trim((string) $validated['captcha_answer']) !== $expectedCaptcha) {
            throw ValidationException::withMessages([
                'captcha_answer' => 'Captcha answer is incorrect. Please try again.',
            ]);
        }

        $user = User::create([
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'patient', 
        ]);

        $request->session()->forget('register_captcha_answer');
        Auth::login($user);
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', 'Please verify your email address to continue.');
    }

public function login(Request $request)
{
    // 1. Validate the input
    $credentials = $request->validate([
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'string', 'max:255'],
    ]);

    // 2. Try to log the user in
    // The 'remember' check keeps them logged in even if they close the browser
    if (Auth::attempt($credentials, $request->has('remember'))) {
        
        // 3. Success! Regenerate session for security
        $request->session()->regenerate();

        $user = auth()->user();
        $role = $user->role;
        $defaultRoute = 'dashboard';

        if ($role === 'super-admin') {
            $defaultRoute = 'superadmin.dashboard';
        } elseif ($role === 'admin') {
            $defaultRoute = 'admin.dashboard';
        } elseif ($role === 'doctor') {
            $defaultRoute = 'doctor.dashboard';
        }

        $intendedUrl = (string) $request->session()->get('url.intended', '');
        $intendedIsEmailVerification = str_contains($intendedUrl, '/email/verify/');

        // If user came from verification email link, allow intended redirect to that signed URL.
        if ($role === 'patient' && !$user->hasVerifiedEmail() && !$intendedIsEmailVerification) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route($defaultRoute));
    }

    // 4. Failure! Send them back with an error
    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
}
    // NEW: Handle Logout
    public function logout(Request $request)
    {
        Auth::logout();

        // Standard Laravel security practice: clear session data
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out.');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors([
            'email' => __($status),
        ]);
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', 'min:8', 'max:255'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', __($status));
        }

        return back()->withErrors([
            'email' => [__($status)],
        ])->withInput($request->only('email'));
    }
}
