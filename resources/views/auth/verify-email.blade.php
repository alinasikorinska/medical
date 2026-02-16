@extends('layouts.app')

@section('content')
<div class="min-h-[80vh] flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-gray-100 p-10">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-black text-gray-900">Verify Your Email</h2>
            <p class="text-gray-500 mt-2">We sent a verification link to your email. Please confirm before continuing.</p>
        </div>

        @if (session('status'))
            <div class="bg-green-50 text-green-700 p-4 rounded-2xl text-sm font-bold mb-6">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="space-y-4">
            @csrf
            <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-2xl font-bold text-lg hover:bg-blue-700 shadow-lg shadow-blue-100 transition-all active:scale-95">
                Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="w-full bg-gray-100 text-gray-700 py-3 rounded-2xl font-bold text-sm hover:bg-gray-200 transition">
                Logout
            </button>
        </form>
    </div>
</div>
@endsection
