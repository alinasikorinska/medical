@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Manage Admins</h1>
            <p class="text-sm text-gray-500 mt-1">Create, edit, and remove admin accounts.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Admins</a>
            <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Time Off</a>
            <a href="{{ route('superadmin.settings') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Settings</a>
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

        <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-8">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Add Admin</h2>
            {{-- Every form on this page uses the same field names, so _form tells which one old() belongs to. --}}
            @php
                $creating = old('_form') === 'create';
            @endphp
            <form action="{{ route('superadmin.admins.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_form" value="create">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" name="name" value="{{ $creating ? old('name') : '' }}" required maxlength="255" placeholder="First name" class="rounded-xl border-gray-200 text-sm">
                    <input type="text" name="surname" value="{{ $creating ? old('surname') : '' }}" required maxlength="255" placeholder="Surname" class="rounded-xl border-gray-200 text-sm">
                    <input type="text" name="phone" value="{{ $creating ? old('phone') : '' }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" placeholder="Phone" class="rounded-xl border-gray-200 text-sm">
                    <input type="email" name="email" value="{{ $creating ? old('email') : '' }}" required maxlength="255" placeholder="Email" class="rounded-xl border-gray-200 text-sm">
                    <input type="password" name="password" required minlength="8" maxlength="255" placeholder="Password" class="rounded-xl border-gray-200 text-sm">
                    <input type="password" name="password_confirmation" required minlength="8" maxlength="255" placeholder="Confirm password" class="rounded-xl border-gray-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Profile Picture</label>
                    <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,.avif" class="text-sm">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Create Admin</button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            @forelse($admins as $admin)
                @php
                    $editing = old('_form') === 'edit-' . $admin->id;
                @endphp
                <div class="bg-white rounded-2xl border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            @php
                                $avatarPath = $admin->profile_picture_url;
                                $initials = strtoupper(substr($admin->name ?? '', 0, 1) . substr($admin->surname ?? '', 0, 1));
                                if ($initials === '') { $initials = 'A'; }
                            @endphp
                            @if($avatarPath)
                                <img src="{{ $avatarPath }}" alt="Admin avatar" class="w-12 h-12 rounded-xl object-cover border border-gray-200">
                            @else
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-sm font-bold">
                                    {{ $initials }}
                                </div>
                            @endif
                            <div>
                                <p class="font-bold text-gray-900">{{ $admin->name }} {{ $admin->surname }}</p>
                                <p class="text-xs text-gray-500">{{ $admin->email }} | {{ $admin->phone }}</p>
                            </div>
                        </div>
                        <form action="{{ route('superadmin.admins.delete', $admin->id) }}" method="POST" onsubmit="return confirm('Delete this admin?')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100">Delete</button>
                        </form>
                    </div>

                    <form action="{{ route('superadmin.admins.update', $admin->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_form" value="edit-{{ $admin->id }}">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="text" name="name" value="{{ $editing ? old('name') : $admin->name }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="text" name="surname" value="{{ $editing ? old('surname') : $admin->surname }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="text" name="phone" value="{{ $editing ? old('phone') : $admin->phone }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="rounded-xl border-gray-200 text-sm">
                            <input type="email" name="email" value="{{ $editing ? old('email') : $admin->email }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="password" name="password" minlength="8" maxlength="255" placeholder="New password (optional)" class="rounded-xl border-gray-200 text-sm">
                            <input type="password" name="password_confirmation" minlength="8" maxlength="255" placeholder="Confirm new password" class="rounded-xl border-gray-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Profile Picture</label>
                            <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,.avif" class="text-sm">
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-black">Save Changes</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500">
                    No admins found.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $admins->links() }}
        </div>
    </div>
</div>
@endsection
