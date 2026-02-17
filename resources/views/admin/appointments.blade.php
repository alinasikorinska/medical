@extends('layouts.app')

@section('content')
@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endif
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Appointments</h1>
            <p class="text-sm text-gray-500 mt-1">Manage all appointments, filters, and reschedules.</p>
        </div>

        @include('admin.partials.nav')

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
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.appointments') }}" method="GET" class="bg-white rounded-2xl border border-gray-100 p-4 mb-6 grid grid-cols-1 md:grid-cols-6 gap-3">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Search User</label>
                <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                       placeholder="Name, email or phone..."
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Doctor</label>
                <select name="doctor_id" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">All Doctors</option>
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}" {{ request('doctor_id') == $doc->id ? 'selected' : '' }}>
                            Dr. {{ $doc->name }} {{ $doc->surname }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}"
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Sort By</label>
                <select name="sort_by" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="date" {{ $sortBy === 'date' ? 'selected' : '' }}>Date</option>
                    <option value="id" {{ $sortBy === 'id' ? 'selected' : '' }}>ID</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Direction</label>
                <select name="sort_dir" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="desc" {{ $sortDir === 'desc' ? 'selected' : '' }}>Newest first</option>
                    <option value="asc" {{ $sortDir === 'asc' ? 'selected' : '' }}>Oldest first</option>
                </select>
            </div>

            <div class="md:col-span-6 flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Apply Filters</button>
                <a href="{{ route('admin.appointments') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Reset</a>
                <button type="button" onclick="openAddModal()" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-green-700">Add Appointment</button>
                <button type="button"
                        id="bulk-delete-btn"
                        onclick="submitBulkDelete()"
                        class="px-4 py-2 rounded-xl bg-red-50 text-red-600 text-sm font-bold hover:bg-red-100 disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled>
                    Delete Selected
                </button>
            </div>
        </form>

        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">
                        <tr>
                            <th class="text-left px-4 py-3">
                                <input type="checkbox" id="select-all-appointments" class="rounded border-gray-300 text-blue-600">
                            </th>
                            <th class="text-left px-4 py-3">ID</th>
                            <th class="text-left px-4 py-3">Patient</th>
                            <th class="text-left px-4 py-3">Doctor</th>
                            <th class="text-left px-4 py-3">Date & Time</th>
                            <th class="text-left px-4 py-3">Status</th>
                            <th class="text-right px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($appointments as $appointment)
                            @php
                                $rawDate = $appointment->appointment_date;
                                $dateDisplay = 'Not set';
                                $dateValue = '';
                                $timeValue = '';

                                try {
                                    if ($rawDate instanceof \Carbon\CarbonInterface) {
                                        $dt = $rawDate;
                                    } elseif (!empty($rawDate)) {
                                        $dt = \Carbon\Carbon::parse($rawDate);
                                    } else {
                                        $dt = null;
                                    }

                                    if (isset($dt) && $dt) {
                                        $dateDisplay = $dt->format('d M Y H:i');
                                        $dateValue = $dt->format('Y-m-d');
                                        $timeValue = $dt->format('H:i');
                                    }
                                } catch (\Throwable $e) {
                                    $dateDisplay = 'Invalid date';
                                }

                                $editPayload = [
                                    'id' => $appointment->id,
                                    'doctor_id' => $appointment->doctor_id,
                                    'date' => $dateValue,
                                    'time' => $timeValue,
                                    'status' => $appointment->status,
                                    'patient' => $appointment->full_name,
                                ];
                            @endphp
                            <tr class="border-t border-gray-100">
                                <td class="px-4 py-3">
                                    <input type="checkbox"
                                           value="{{ $appointment->id }}"
                                           class="appointment-checkbox rounded border-gray-300 text-blue-600">
                                </td>
                                <td class="px-4 py-3 font-semibold text-gray-900">#{{ $appointment->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $appointment->full_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $appointment->email }}</div>
                                    <div class="text-xs text-gray-500">{{ $appointment->phone }}</div>
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    @if($appointment->doctor)
                                        Dr. {{ $appointment->doctor->name }} {{ $appointment->doctor->surname }}
                                    @else
                                        <span class="text-gray-400">Doctor removed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-700">
                                    {{ $dateDisplay }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $appointment->status === 'cancelled' ? 'bg-red-50 text-red-600' : ($appointment->status === 'confirmed' ? 'bg-green-50 text-green-700' : 'bg-yellow-50 text-yellow-700') }}">
                                        {{ $appointment->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button"
                                                class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold hover:bg-blue-700"
                                                data-appointment='@json($editPayload, JSON_HEX_APOS | JSON_HEX_QUOT)'
                                                onclick="openEditModal(JSON.parse(this.dataset.appointment))">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.appointments.delete', $appointment->id) }}" method="POST" onsubmit="return confirm('Delete appointment #{{ $appointment->id }}?');">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-gray-500">No appointments found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-t border-gray-100">
                {{ $appointments->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

{{-- Add Modal --}}
<div id="add-appointment-modal" data-open-on-load="{{ $errors->any() && old('full_name') ? '1' : '0' }}" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-gray-100 shadow-xl">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900">Add New Appointment</h3>
            <button type="button" onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="appointment-add-form" action="{{ route('admin.appointments.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Patient Full Name</label>
                <input id="add-patient-name" type="text" name="full_name" value="{{ old('full_name') }}" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm" placeholder="e.g. John Doe">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Patient Email</label>
                    <input id="add-patient-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="w-full rounded-xl border-gray-200 text-sm" placeholder="e.g. john@example.com">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Patient Phone</label>
                    <input id="add-patient-phone" type="tel" name="phone" value="{{ old('phone') }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full rounded-xl border-gray-200 text-sm" placeholder="e.g. +1234567890">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Doctor</label>
                <select id="add-doctor" name="doctor_id" required class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">Select a doctor</option>
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}"
                                {{ (string) old('doctor_id') === (string) $doc->id ? 'selected' : '' }}
                                data-working-days='@json(array_keys($doc->doctorProfile->working_days ?? []), JSON_HEX_APOS | JSON_HEX_QUOT)'
                                data-blocked-dates='@json($doctorBlockedDatesMap[$doc->id] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT)'>
                            Dr. {{ $doc->name }} {{ $doc->surname }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Date</label>
                    <input id="add-date" type="text" name="appointment_date" value="{{ old('appointment_date') }}" required placeholder="Select a date" class="w-full rounded-xl border-gray-200 text-sm bg-white" disabled>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Time Slot</label>
                    <select id="add-time" name="appointment_time" required class="w-full rounded-xl border-gray-200 text-sm" disabled>
                        <option value="">Select doctor and date</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                <select id="add-status" name="status" required class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="created" {{ old('status') === 'created' ? 'selected' : '' }}>created</option>
                    <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>pending</option>
                    <option value="unpaid" {{ old('status') === 'unpaid' ? 'selected' : '' }}>unpaid</option>
                    <option value="confirmed" {{ old('status') === 'confirmed' ? 'selected' : '' }}>confirmed</option>
                    <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>cancelled</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-green-600 text-white text-sm font-bold hover:bg-green-700">Create Appointment</button>
            </div>
        </form>
    </div>
</div>

<form id="bulk-delete-form" action="{{ route('admin.appointments.bulk-delete') }}" method="POST" class="hidden">
    @csrf
    <div id="bulk-delete-inputs"></div>
</form>

<div id="appointment-modal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-gray-100 shadow-xl">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900">Edit Appointment</h3>
            <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">&times;</button>
        </div>
        <form id="appointment-edit-form" method="POST" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Patient</label>
                <input id="edit-patient" type="text" disabled class="w-full rounded-xl border-gray-200 bg-gray-100 text-sm">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Doctor</label>
                <select id="edit-doctor" name="doctor_id" required class="w-full rounded-xl border-gray-200 text-sm">
                    @foreach($doctors as $doc)
                        <option value="{{ $doc->id }}"
                                data-working-days='@json(array_keys($doc->doctorProfile->working_days ?? []), JSON_HEX_APOS | JSON_HEX_QUOT)'
                                data-blocked-dates='@json($doctorBlockedDatesMap[$doc->id] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT)'>
                            Dr. {{ $doc->name }} {{ $doc->surname }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Date</label>
                    <input id="edit-date" type="text" name="appointment_date" required placeholder="Select a date" class="w-full rounded-xl border-gray-200 text-sm bg-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Time Slot</label>
                    <select id="edit-time" name="appointment_time" class="w-full rounded-xl border-gray-200 text-sm">
                        <option value="">Select doctor and date</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                <select id="edit-status" name="status" required class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="created">created</option>
                    <option value="pending">pending</option>
                    <option value="unpaid">unpaid</option>
                    <option value="confirmed">confirmed</option>
                    <option value="cancelled">cancelled</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Save Changes</button>
            </div>
        </form>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="{{ asset('js/fallback/admin-appointments.js') }}"></script>
@endif
@endsection

