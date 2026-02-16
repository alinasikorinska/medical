@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Doctor Dashboard</h1>
            <p class="text-sm text-gray-500 mt-1">Your appointments and patient notes.</p>
        </div>
        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('doctor.dashboard') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold">Appointments</a>
            <a href="{{ route('doctor.settings') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Profile Settings</a>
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

        <form action="{{ route('doctor.dashboard') }}" method="GET" class="bg-white rounded-2xl border border-gray-100 p-4 mb-6 grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Search Patient</label>
                <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                       placeholder="Name, email or phone..."
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Date</label>
                <input type="date" name="date" value="{{ request('date') }}"
                       class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <div class="md:col-span-3 flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Apply Filters</button>
                <a href="{{ route('doctor.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Reset</a>
            </div>
        </form>

        <div class="space-y-4">
            @forelse($appointments as $appointment)
                <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3 mb-4">
                        <div>
                            <p class="font-bold text-gray-900">#{{ $appointment->id }} • {{ $appointment->full_name }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ $appointment->email }} • {{ $appointment->phone }}</p>
                            <p class="text-xs text-gray-500 mt-1">{{ $appointment->appointment_date->format('d M Y H:i') }}</p>
                            @if($appointment->notes)
                                <p class="text-xs text-gray-600 mt-2"><span class="font-bold">Patient notes:</span> {{ $appointment->notes }}</p>
                            @endif
                        </div>
                        <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $appointment->status === 'cancelled' ? 'bg-red-50 text-red-600' : ($appointment->status === 'confirmed' ? 'bg-green-50 text-green-700' : 'bg-yellow-50 text-yellow-700') }}">
                            {{ $appointment->status }}
                        </span>
                    </div>

                    <form action="{{ route('doctor.appointments.comment', $appointment->id) }}" method="POST" class="space-y-2">
                        @csrf
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider">Doctor Comment</label>
                        <textarea name="doctor_comments" rows="3" maxlength="4000" class="w-full rounded-xl border-gray-200 text-sm" placeholder="Write your comment for this appointment...">{{ old('doctor_comments', $appointment->doctor_comments) }}</textarea>
                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">
                                Save Comment
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-500">
                    No appointments found for your filters.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $appointments->links() }}
        </div>
    </div>
</div>
@endsection
