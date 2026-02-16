@extends('layouts.app')

@section('content')
<div class="min-h-[90vh] flex items-center justify-center px-4 py-12">
    <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl border border-gray-100 p-10">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-black text-gray-900">Create Account</h2>
            <p class="text-gray-500 mt-2">Join our medical community today</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-600 p-4 rounded-2xl text-sm font-bold mb-6">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('status'))
            <div class="bg-green-50 text-green-700 p-4 rounded-2xl text-sm font-bold mb-6">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6" autocomplete="on">
            @csrf

            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
            <input type="text" name="fake_username" tabindex="-1" autocomplete="username" class="hidden" aria-hidden="true">
            <input type="password" name="fake_password" tabindex="-1" autocomplete="new-password" class="hidden" aria-hidden="true">

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">First Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="John">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Surname</label>
                <input type="text" name="surname" value="{{ old('surname') }}" required maxlength="255" class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Doe">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="john@example.com">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="+1 (555) 000-0000">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Password</label>
                <div class="relative">
                    <input id="registerPassword" type="password" name="password" required minlength="8" maxlength="255" autocomplete="new-password" readonly data-lpignore="true" data-form-type="other" class="w-full border-gray-200 rounded-2xl p-4 pr-12 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Enter password">
                    <button type="button" id="toggleRegisterPassword" class="absolute inset-y-0 right-0 px-4 text-gray-400 hover:text-gray-600" aria-label="Show password">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 js-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z" />
                        </svg>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden js-eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.043-3.368m2.225-1.92A9.96 9.96 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.83 2M3 3l18 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Confirm Password</label>
                <div class="relative">
                    <input id="registerPasswordConfirmation" type="password" name="password_confirmation" required minlength="8" maxlength="255" autocomplete="new-password" readonly data-lpignore="true" data-form-type="other" class="w-full border-gray-200 rounded-2xl p-4 pr-12 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Confirm password">
                    <button type="button" id="toggleRegisterPasswordConfirmation" class="absolute inset-y-0 right-0 px-4 text-gray-400 hover:text-gray-600" aria-label="Show password confirmation">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 js-eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z" />
                        </svg>
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden js-eye-closed" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.956 9.956 0 012.043-3.368m2.225-1.92A9.96 9.96 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411M15 12a3 3 0 00-3-3m0 0a3 3 0 00-2.83 2M3 3l18 18" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Security Check: {{ $captchaA ?? 0 }} + {{ $captchaB ?? 0 }} = ?</label>
                <input type="text" name="captcha_answer" value="{{ old('captcha_answer') }}" required maxlength="10" pattern="^\d+$" inputmode="numeric" class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Type the result">
            </div>

            <div class="md:col-span-2 pt-2">
                <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-2xl font-bold text-lg hover:bg-blue-700 shadow-lg shadow-blue-100 transition-all active:scale-95">
                    Register Now
                </button>
            </div>
        </form>

        <div class="mt-8 text-center">
            <p class="text-sm text-gray-500">
                Already have an account? <a href="/login" class="text-blue-600 font-bold hover:underline">Log in</a>
            </p>
        </div>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="{{ asset('js/fallback/auth.js') }}"></script>
@endif
@endsection
