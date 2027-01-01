@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Manage Doctors</h1>
            <p class="text-sm text-gray-500 mt-1">Create, edit, and remove doctors with full profile and specialties.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Admins</a>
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
            <h2 class="text-lg font-bold text-gray-900 mb-4">Add Doctor</h2>
            {{-- Every form on this page uses the same field names, so _form tells which one old() belongs to. --}}
            @php
                $creating = old('_form') === 'create';
            @endphp
            <form action="{{ route('superadmin.doctors.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="_form" value="create">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <input type="text" name="name" value="{{ $creating ? old('name') : '' }}" required maxlength="255" placeholder="First name" class="rounded-xl border-gray-200 text-sm">
                    <input type="text" name="surname" value="{{ $creating ? old('surname') : '' }}" required maxlength="255" placeholder="Surname" class="rounded-xl border-gray-200 text-sm">
                    <input type="text" name="phone" value="{{ $creating ? old('phone') : '' }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" placeholder="Phone" class="rounded-xl border-gray-200 text-sm">
                    <input type="email" name="email" value="{{ $creating ? old('email') : '' }}" required maxlength="255" placeholder="Email" class="rounded-xl border-gray-200 text-sm">
                    <input type="password" name="password" required minlength="8" maxlength="255" placeholder="Password" class="rounded-xl border-gray-200 text-sm">
                    <input type="password" name="password_confirmation" required minlength="8" maxlength="255" placeholder="Confirm password" class="rounded-xl border-gray-200 text-sm">
                    <input type="number" min="0" max="80" name="experience_years" value="{{ $creating ? old('experience_years') : '' }}" required placeholder="Experience years" class="rounded-xl border-gray-200 text-sm">
                    <input type="number" step="0.01" min="0" name="price_per_visit" value="{{ $creating ? old('price_per_visit') : '' }}" required placeholder="Price per visit" class="rounded-xl border-gray-200 text-sm">
                    <input type="number" min="5" max="240" name="slot_duration_minutes" value="{{ $creating ? old('slot_duration_minutes') : '' }}" required placeholder="Slot duration (min)" class="rounded-xl border-gray-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Profile Picture</label>
                    <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,.avif" class="text-sm">
                </div>
                <textarea name="bio" rows="3" maxlength="4000" placeholder="Bio..." class="w-full rounded-xl border-gray-200 text-sm">{{ $creating ? old('bio') : '' }}</textarea>

                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Specialties</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        @foreach($specialties as $specialty)
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" name="specialties[]" value="{{ $specialty->id }}" @checked($creating && in_array($specialty->id, (array) old('specialties', []))) class="rounded border-gray-300 text-blue-600">
                                {{ $specialty->name }}
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-2">
                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                            <input type="checkbox" name="use_new_specialty" value="1" @checked($creating && old('use_new_specialty')) class="rounded border-gray-300 text-blue-600">
                            + New Specialty
                        </label>
                        <input type="text" name="new_specialty_name" value="{{ $creating ? old('new_specialty_name') : '' }}" maxlength="100" placeholder="Custom specialty name..." class="md:col-span-2 rounded-xl border-gray-200 text-sm">
                    </div>
                </div>

                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Working Days & Hours</p>
                    <div class="space-y-2">
                        @foreach($days as $day)
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-2 items-center border border-gray-100 rounded-xl p-3">
                                <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                                    <input type="checkbox" name="working_days[]" value="{{ $day }}" @checked($creating && in_array($day, (array) old('working_days', []), true)) class="rounded border-gray-300 text-blue-600">
                                    {{ $day }}
                                </label>
                                <div class="md:col-span-3 grid grid-cols-2 gap-2">
                                    <input type="time" name="day_start[{{ $day }}]" value="{{ $creating ? old("day_start.$day") : '09:00' }}" class="rounded-xl border-gray-200 text-sm">
                                    <input type="time" name="day_end[{{ $day }}]" value="{{ $creating ? old("day_end.$day") : '17:00' }}" class="rounded-xl border-gray-200 text-sm">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Create Doctor</button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            @forelse($doctors as $doctor)
                @php
                    $editing = old('_form') === 'edit-' . $doctor->id;
                    $profile = $doctor->doctorProfile;
                    $doctorWorking = $profile->working_days ?? [];
                    $selectedSpecialties = $editing
                        ? (array) old('specialties', [])
                        : ($profile ? $profile->specialties->pluck('id')->all() : []);
                    $selectedDays = $editing ? (array) old('working_days', []) : array_keys($doctorWorking);
                @endphp
                <div class="bg-white rounded-2xl border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-3">
                            @php
                                $avatarPath = $doctor->profile_picture_url;
                                $initials = strtoupper(substr($doctor->name ?? '', 0, 1) . substr($doctor->surname ?? '', 0, 1));
                                if ($initials === '') { $initials = 'D'; }
                            @endphp
                            @if($avatarPath)
                                <img src="{{ $avatarPath }}" alt="Doctor avatar" class="w-12 h-12 rounded-xl object-cover border border-gray-200">
                            @else
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-sm font-bold">
                                    {{ $initials }}
                                </div>
                            @endif
                            <div>
                            <p class="font-bold text-gray-900">Dr. {{ $doctor->name }} {{ $doctor->surname }}</p>
                            <p class="text-xs text-gray-500">{{ $doctor->email }} | {{ $doctor->phone }}</p>
                            </div>
                        </div>
                        <form action="{{ route('superadmin.doctors.delete', $doctor->id) }}" method="POST" onsubmit="return confirm('Delete this doctor?')">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100">Delete</button>
                        </form>
                    </div>

                    <form action="{{ route('superadmin.doctors.update', $doctor->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="hidden" name="_form" value="edit-{{ $doctor->id }}">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <input type="text" name="name" value="{{ $editing ? old('name') : $doctor->name }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="text" name="surname" value="{{ $editing ? old('surname') : $doctor->surname }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="text" name="phone" value="{{ $editing ? old('phone') : $doctor->phone }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="rounded-xl border-gray-200 text-sm">
                            <input type="email" name="email" value="{{ $editing ? old('email') : $doctor->email }}" required maxlength="255" class="rounded-xl border-gray-200 text-sm">
                            <input type="password" name="password" minlength="8" maxlength="255" placeholder="New password (optional)" class="rounded-xl border-gray-200 text-sm">
                            <input type="password" name="password_confirmation" minlength="8" maxlength="255" placeholder="Confirm new password" class="rounded-xl border-gray-200 text-sm">
                            <input type="number" min="0" max="80" name="experience_years" value="{{ $editing ? old('experience_years') : ($profile->experience_years ?? 0) }}" required class="rounded-xl border-gray-200 text-sm">
                            <input type="number" step="0.01" min="0" name="price_per_visit" value="{{ $editing ? old('price_per_visit') : ($profile->price_per_visit ?? 0) }}" required class="rounded-xl border-gray-200 text-sm">
                            <input type="number" min="5" max="240" name="slot_duration_minutes" value="{{ $editing ? old('slot_duration_minutes') : ($profile->slot_duration_minutes ?? 30) }}" required class="rounded-xl border-gray-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Profile Picture</label>
                            <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,.avif" class="text-sm">
                        </div>
                        <textarea name="bio" rows="3" maxlength="4000" class="w-full rounded-xl border-gray-200 text-sm">{{ $editing ? old('bio') : ($profile->bio ?? '') }}</textarea>

                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Specialties</p>
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                @foreach($specialties as $specialty)
                                    <label class="inline-flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="specialties[]" value="{{ $specialty->id }}" @checked(in_array($specialty->id, $selectedSpecialties)) class="rounded border-gray-300 text-blue-600">
                                        {{ $specialty->name }}
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-2">
                                <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                                    <input type="checkbox" name="use_new_specialty" value="1" @checked($editing && old('use_new_specialty')) class="rounded border-gray-300 text-blue-600">
                                    + New Specialty
                                </label>
                                <input type="text" name="new_specialty_name" value="{{ $editing ? old('new_specialty_name') : '' }}" maxlength="100" placeholder="Custom specialty name..." class="md:col-span-2 rounded-xl border-gray-200 text-sm">
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Working Days & Hours</p>
                            <div class="space-y-2">
                                @foreach($days as $day)
                                    @php
                                        $window = $doctorWorking[$day] ?? null;
                                        $start = $window ? explode('-', $window)[0] : '09:00';
                                        $end = $window ? explode('-', $window)[1] : '17:00';
                                        if ($editing) {
                                            $start = old("day_start.$day");
                                            $end = old("day_end.$day");
                                        }
                                    @endphp
                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-2 items-center border border-gray-100 rounded-xl p-3">
                                        <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                                            <input type="checkbox" name="working_days[]" value="{{ $day }}" @checked(in_array($day, $selectedDays, true)) class="rounded border-gray-300 text-blue-600">
                                            {{ $day }}
                                        </label>
                                        <div class="md:col-span-3 grid grid-cols-2 gap-2">
                                            <input type="time" name="day_start[{{ $day }}]" value="{{ $start }}" class="rounded-xl border-gray-200 text-sm">
                                            <input type="time" name="day_end[{{ $day }}]" value="{{ $end }}" class="rounded-xl border-gray-200 text-sm">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-black">Save Changes</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500">
                    No doctors found.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $doctors->links() }}
        </div>
    </div>
</div>
@endsection
