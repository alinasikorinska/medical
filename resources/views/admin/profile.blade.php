@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-3xl mx-auto px-4">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Admin Profile</h1>
                <p class="text-sm text-gray-500 mt-1">Update your account info.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-bold text-blue-600 hover:underline">Back to Dashboard</a>
        </div>

        @include('admin.partials.nav')

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
            <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="flex items-center gap-4">
                    @if(auth()->user()->profile_picture)
                        <img src="{{ asset('storage/' . str_replace('\\', '/', auth()->user()->profile_picture)) }}" alt="Profile picture" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name . ' ' . auth()->user()->surname) }}&background=e2e8f0&color=1e293b&size=128';" class="w-16 h-16 rounded-2xl object-cover border border-gray-200">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 font-bold flex items-center justify-center border border-blue-100">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1">
                        <label for="profile_picture" class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Profile Picture</label>
                        <input id="profile_picture" name="profile_picture" type="file" accept=".jpg,.jpeg,.png,.webp,.avif" class="w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">First Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', auth()->user()->name) }}" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    </div>
                    <div>
                        <label for="surname" class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Surname</label>
                        <input id="surname" name="surname" type="text" value="{{ old('surname', auth()->user()->surname) }}" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                    </div>
                </div>

                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Phone</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', auth()->user()->phone) }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wide text-gray-500 mb-1">Email (Locked)</label>
                    <input type="text" value="{{ auth()->user()->email }}" disabled class="w-full bg-gray-100 border border-gray-200 rounded-xl px-4 py-3 text-sm text-gray-500 cursor-not-allowed">
                </div>

                <button type="submit" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition">
                    Save Changes
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
