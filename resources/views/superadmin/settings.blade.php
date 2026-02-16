@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-4xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Site Settings</h1>
            <p class="text-sm text-gray-500 mt-1">Update clinic branding and contact details used across the app.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Admins</a>
            <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Time Off</a>
            <a href="{{ route('superadmin.settings') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Settings</a>
            <a href="{{ route('superadmin.profile') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Profile</a>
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
            <form method="POST" action="{{ route('superadmin.settings.update') }}" class="space-y-5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Clinic Name</label>
                    <input type="text" name="clinic_name" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm"
                           value="{{ old('clinic_name', $settings['clinic_name'] ?? 'Clinic+') }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Contact Email</label>
                    <input type="email" name="contact_email" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm"
                           value="{{ old('contact_email', $settings['contact_email'] ?? 'support@medical.local') }}">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Contact Phone</label>
                    <input type="text" name="contact_phone" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full rounded-xl border-gray-200 text-sm"
                           value="{{ old('contact_phone', $settings['contact_phone'] ?? '+1 (234) 567-890') }}">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
