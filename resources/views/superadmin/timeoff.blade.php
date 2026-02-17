@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Doctor Time-Off Requests</h1>
            <p class="text-sm text-gray-500 mt-1">Review and moderate day off, sick leave, and vacation requests.</p>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Overview</a>
            <a href="{{ route('superadmin.doctors') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Doctors</a>
            <a href="{{ route('superadmin.admins') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Admins</a>
            <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Time Off</a>
            <a href="{{ route('superadmin.settings') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Settings</a>
            <a href="{{ route('superadmin.profile') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Profile</a>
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

        <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-6">
            <form method="GET" action="{{ route('superadmin.timeoff') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Doctor</label>
                    <select name="doctor_id" class="w-full rounded-xl border-gray-200 text-sm">
                        <option value="">All doctors</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" {{ (string) request('doctor_id') === (string) $doctor->id ? 'selected' : '' }}>
                                Dr. {{ $doctor->name }} {{ $doctor->surname }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Day</label>
                    <input type="date" name="date" value="{{ request('date') }}" class="w-full rounded-xl border-gray-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border-gray-200 text-sm">
                        <option value="">All statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Filter</button>
                    <a href="{{ route('superadmin.timeoff') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Doctor</th>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Type</th>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Range</th>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Reason</th>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Status</th>
                        <th class="px-4 py-3 text-left font-bold text-gray-600">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $item)
                        @php
                            $doctor = $item->doctorProfile?->user;
                        @endphp
                        <tr class="border-t border-gray-100 align-top">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900">
                                    {{ $doctor ? ('Dr. ' . $doctor->name . ' ' . $doctor->surname) : 'Unknown doctor' }}
                                </div>
                                <div class="text-xs text-gray-500">Request #{{ $item->id }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ str_replace('_', ' ', ucfirst($item->type)) }}</td>
                            <td class="px-4 py-3 text-gray-700">
                                {{ $item->start_at->format('d M Y H:i') }}<br>
                                <span class="text-xs text-gray-500">to {{ $item->end_at->format('d M Y H:i') }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-700 max-w-xs whitespace-normal break-words">{{ $item->reason ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $item->status === 'approved' ? 'bg-green-50 text-green-700' : ($item->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700') }}">
                                    {{ $item->status }}
                                </span>
                                @if($item->approver)
                                    <div class="text-[11px] text-gray-500 mt-1">by {{ $item->approver->name }} {{ $item->approver->surname }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('superadmin.timeoff.status', $item->id) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
                                    <input type="hidden" name="date" value="{{ request('date') }}">
                                    <input type="hidden" name="status_filter" value="{{ request('status') }}">
                                    <select name="status" class="w-full rounded-lg border-gray-200 text-xs">
                                        <option value="pending" {{ $item->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="approved" {{ $item->status === 'approved' ? 'selected' : '' }}>Approved</option>
                                        <option value="rejected" {{ $item->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                    </select>
                                    <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-gray-900 text-white text-xs font-bold hover:bg-black">
                                        Update
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">No time-off requests found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $requests->links() }}
        </div>
    </div>
</div>
@endsection
