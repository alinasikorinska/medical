<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetLinkRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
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

    public function register(RegisterRequest $request)
    {
        $validated = $request->validated();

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

        // RegisterRequest refuses new sign-ups once this reaches the limit.
        RateLimiter::hit($request->rateLimitKey(), 3600);

        $request->session()->forget('register_captcha_answer');
        Auth::login($user);
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', 'Please verify your email address to continue.');
    }

public function login(LoginRequest $request)
{
    $credentials = $request->validated();

    if (Auth::attempt($credentials, $request->has('remember'))) {
        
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

        if ($role === 'patient' && !$user->hasVerifiedEmail() && !$intendedIsEmailVerification) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route($defaultRoute));
    }

    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
}

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been logged out.');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(SendResetLinkRequest $request)
    {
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

    public function resetPassword(ResetPasswordRequest $request)
    {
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
