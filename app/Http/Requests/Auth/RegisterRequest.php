<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class RegisterRequest extends FormRequest
{
    /** Successful sign-ups allowed from one IP address per hour. */
    private const REGISTRATIONS_PER_HOUR = 3;

    /**
     * The limit is checked before the rules. AuthController counts only accounts actually
     * created, so a mistyped captcha or password doesn't use up a real person's allowance.
     */
    protected function prepareForValidation(): void
    {
        if (RateLimiter::tooManyAttempts($this->rateLimitKey(), self::REGISTRATIONS_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => 'Too many accounts were created from your network. Please try again in an hour.',
            ]);
        }
    }

    public function rateLimitKey(): string
    {
        return 'register:' . $this->ip();
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users'],
            'password' => 'required|string|min:8|confirmed',
            'captcha_answer' => 'required|string|max:20',
            'website' => 'nullable|string|max:0',
        ];
    }
}
