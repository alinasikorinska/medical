@extends('layouts.app')

@section('content')
<div class="min-h-[80vh] flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-gray-100 p-10">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-black text-gray-900">Welcome Back</h2>
            <p class="text-gray-500 mt-2">Log in to manage your appointments</p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="space-y-6" autocomplete="on">
            @csrf

            @if ($errors->any())
                <div class="bg-red-50 text-red-600 p-4 rounded-2xl text-sm font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <input type="text" name="fake_username" autocomplete="username" tabindex="-1" class="hidden" aria-hidden="true">
            <input type="password" name="fake_password" autocomplete="current-password" tabindex="-1" class="hidden" aria-hidden="true">

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false"
                       class="w-full border-gray-200 rounded-2xl p-4 bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none transition-all"
                       placeholder="name@example.com">
            </div>

            <div>
                <div class="flex justify-between mb-2">
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-bold text-blue-600 hover:underline">Forgot?</a>
                </div>
                <div class="relative">
                    <input id="password" type="password" name="password" required maxlength="255" autocomplete="new-password" readonly data-lpignore="true" data-form-type="other"
                           class="w-full border-gray-200 rounded-2xl p-4 pr-12 bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none transition-all"
                           placeholder="Enter password">
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 px-4 text-gray-400 hover:text-gray-600" aria-label="Show password">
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

            <div class="flex items-center">
                <input type="checkbox" name="remember" id="remember" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="remember" class="ml-2 text-sm text-gray-600">Remember me</label>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-2xl font-bold text-lg hover:bg-blue-700 shadow-lg shadow-blue-100 transition-all active:scale-95">
                Sign In
            </button>
        </form>

        <div class="mt-8 text-center">
            <p class="text-sm text-gray-500">
                New here? <a href="/register" class="text-blue-600 font-bold hover:underline">Create an account</a>
            </p>
        </div>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="{{ asset('js/fallback/auth.js') }}"></script>
@endif
@endsection
