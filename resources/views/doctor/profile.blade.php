@extends('layouts.app')

@section('content')
@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endif
<div id="doctor-settings-root"
     class="min-h-screen bg-gray-50 py-10"
     data-working-days='@json($doctor->doctorProfile->working_days ?? [])'>
    <div class="max-w-5xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Doctor Profile</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your personal info and schedule settings.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('doctor.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Dashboard</a>
            <a href="{{ route('doctor.settings') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Profile Settings</a>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif
        @if(session('warning'))
            <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-700">
                {{ session('warning') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        @php
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
            $workingDays = old('working_days', array_keys($doctor->doctorProfile->working_days ?? []));
            $savedWindows = $doctor->doctorProfile->working_days ?? [];
        @endphp

        <form action="{{ route('doctor.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Personal Information</h2>

                <div class="flex items-center gap-4 mb-4">
                    @if($doctor->profile_picture)
                        <img src="{{ asset('storage/' . str_replace('\\', '/', $doctor->profile_picture)) }}" alt="Profile" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($doctor->name . ' ' . $doctor->surname) }}&background=e2e8f0&color=1e293b&size=128';" class="w-16 h-16 rounded-2xl object-cover border border-gray-200">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 font-bold flex items-center justify-center border border-blue-100">
                            {{ strtoupper(substr($doctor->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Profile Picture</label>
                        <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,.avif" class="w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">First Name</label>
                        <input type="text" name="name" value="{{ old('name', $doctor->name) }}" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Surname</label>
                        <input type="text" name="surname" value="{{ old('surname', $doctor->surname) }}" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $doctor->phone) }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full rounded-xl border-gray-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Email (Locked)</label>
                        <input type="text" value="{{ $doctor->email }}" disabled class="w-full rounded-xl border-gray-200 bg-gray-100 text-sm text-gray-500 cursor-not-allowed">
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Professional Information</h2>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Bio</label>
                        <textarea name="bio" rows="4" maxlength="4000" class="w-full rounded-xl border-gray-200 text-sm" placeholder="Short doctor bio...">{{ old('bio', $doctor->doctorProfile->bio) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Experience Years</label>
                            <input type="number" min="0" max="80" name="experience_years" value="{{ old('experience_years', $doctor->doctorProfile->experience_years) }}" required class="w-full rounded-xl border-gray-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Price Per Visit</label>
                            <input type="number" step="0.01" min="0" name="price_per_visit" value="{{ old('price_per_visit', $doctor->doctorProfile->price_per_visit) }}" required class="w-full rounded-xl border-gray-200 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Slot Duration (minutes)</label>
                            <input type="number" min="5" max="240" name="slot_duration_minutes" value="{{ old('slot_duration_minutes', $doctor->doctorProfile->slot_duration_minutes ?? 30) }}" required class="w-full rounded-xl border-gray-200 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-4">Working Days & Hours</h2>
                <p class="text-xs text-gray-500 mb-4">Select active days and define your time window for each day.</p>

                <div class="space-y-3">
                    @foreach($days as $day)
                        @php
                            $oldStart = old("day_start.{$day}");
                            $oldEnd = old("day_end.{$day}");
                            $savedWindow = $savedWindows[$day] ?? null;
                            $savedStart = $savedWindow ? explode('-', $savedWindow)[0] : '09:00';
                            $savedEnd = $savedWindow ? explode('-', $savedWindow)[1] : '17:00';
                            $isChecked = in_array($day, $workingDays, true);
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-center border border-gray-100 rounded-xl p-3">
                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-gray-700">
                                <input type="checkbox" name="working_days[]" value="{{ $day }}" {{ $isChecked ? 'checked' : '' }} class="rounded border-gray-300 text-blue-600">
                                {{ $day }}
                            </label>
                            <div class="md:col-span-3 grid grid-cols-2 gap-3">
                                <input type="time" name="day_start[{{ $day }}]" value="{{ $oldStart ?? $savedStart }}" class="w-full rounded-xl border-gray-200 text-sm">
                                <input type="time" name="day_end[{{ $day }}]" value="{{ $oldEnd ?? $savedEnd }}" class="w-full rounded-xl border-gray-200 text-sm">
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">
                    Save Profile
                </button>
            </div>
        </form>

        <div class="mt-8 bg-white rounded-2xl border border-gray-100 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-1">Request Time Off / Sick Leave</h2>
            <p class="text-xs text-gray-500 mb-4">Choose a date-time range. Partial hours and multi-day requests are supported.</p>

            <form action="{{ route('doctor.timeoff.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Type</label>
                        <select name="type" required class="w-full rounded-xl border-gray-200 text-sm">
                            <option value="day_off" {{ old('type') === 'day_off' ? 'selected' : '' }}>Day Off</option>
                            <option value="sick_leave" {{ old('type') === 'sick_leave' ? 'selected' : '' }}>Sick Leave</option>
                            <option value="vacation" {{ old('type') === 'vacation' ? 'selected' : '' }}>Vacation</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Start</label>
                        <input id="timeoff-start" type="text" name="start_at" value="{{ old('start_at') }}" required placeholder="Select start date/time" class="w-full rounded-xl border-gray-200 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">End</label>
                        <input id="timeoff-end" type="text" name="end_at" value="{{ old('end_at') }}" required placeholder="Select end date/time" class="w-full rounded-xl border-gray-200 text-sm bg-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Reason (optional)</label>
                    <textarea name="reason" rows="3" maxlength="2000" class="w-full rounded-xl border-gray-200 text-sm" placeholder="Briefly describe why you need time off...">{{ old('reason') }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 bg-white rounded-2xl border border-gray-100 p-6">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Your Time-Off Requests</h2>
            <div class="space-y-3">
                @forelse($timeOffRequests as $requestItem)
                    <div class="border border-gray-100 rounded-xl p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-gray-900">
                                {{ str_replace('_', ' ', ucfirst($requestItem->type)) }}
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $requestItem->start_at->format('d M Y H:i') }} - {{ $requestItem->end_at->format('d M Y H:i') }}
                            </p>
                            @if($requestItem->reason)
                                <p class="text-xs text-gray-600 mt-1">{{ $requestItem->reason }}</p>
                            @endif
                        </div>
                        <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase
                            {{ $requestItem->status === 'approved' ? 'bg-green-50 text-green-700' : ($requestItem->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700') }}">
                            {{ $requestItem->status }}
                        </span>
                    </div>
                @empty
                    <div class="text-sm text-gray-500">No time-off requests submitted yet.</div>
                @endforelse
            </div>
            <div class="mt-4">
                {{ $timeOffRequests->links() }}
            </div>
        </div>
    </div>
</div>
@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="{{ asset('js/fallback/doctor-settings.js') }}"></script>
@endif
@endsection
