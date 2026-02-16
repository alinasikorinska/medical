@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Super Admin Dashboard</h1>
            <p class="text-sm text-gray-500 mt-1">High-level management tools.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Admins</a>
            <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Time Off</a>
            <a href="{{ route('superadmin.settings') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Settings</a>
            <a href="{{ route('superadmin.profile') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Profile</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-bold">Doctors</p>
                <p class="text-3xl font-black text-gray-900 mt-2">{{ $doctorCount }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-bold">Admins</p>
                <p class="text-3xl font-black text-gray-900 mt-2">{{ $adminCount }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                <p class="text-xs text-gray-400 uppercase tracking-wider font-bold">Patients</p>
                <p class="text-3xl font-black text-gray-900 mt-2">{{ $patientCount }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
