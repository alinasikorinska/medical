@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-4xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Super Admin Profile</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your account details and login credentials.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Admins</a>
            <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Time Off</a>
            <a href="{{ route('superadmin.settings') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Settings</a>
            <a href="{{ route('superadmin.profile') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Profile</a>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-gray-100 p-6">
            <form action="{{ route('superadmin.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="flex items-center gap-4">
                    @if(auth()->user()->profile_picture)
                        <img src="{{ asset('storage/' . str_replace('\\', '/', auth()->user()->profile_picture)) }}" alt="Profile picture" class="w-16 h-16 rounded-2xl object-cover border border-gray-200">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 font-bold flex items-center justify-center border border-blue-100">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1">
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Profile Picture</label>
                        <input name="profile_picture" type="file" accept=".jpg,.jpeg,.png,.webp,.avif" class="w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">First Name</label>
                        <input name="name" type="text" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Surname</label>
                        <input name="surname" type="text" value="{{ old('surname', auth()->user()->surname) }}" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Phone</label>
                        <input name="phone" type="text" value="{{ old('phone', auth()->user()->phone) }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Email</label>
                        <input name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">New Password (optional)</label>
                        <input name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Confirm New Password</label>
                        <input name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition">
                    Save Changes
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
