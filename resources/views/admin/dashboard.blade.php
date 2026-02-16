@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-10">
    <div class="max-w-6xl mx-auto px-4">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-black text-gray-900">Admin Dashboard</h1>
                <p class="text-sm text-gray-500 mt-1">Overview of clinic activity</p>
            </div>
            <a href="{{ route('home') }}" class="text-sm font-bold text-blue-600 hover:underline">Back to site</a>
        </div>

        @include('admin.partials.nav')

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <p class="text-xs uppercase tracking-wider text-gray-400 font-bold mb-2">Total Appointments</p>
                <p class="text-4xl font-black text-gray-900">{{ $stats['total_appointments'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <p class="text-xs uppercase tracking-wider text-gray-400 font-bold mb-2">Unassigned Tickets</p>
                <p class="text-4xl font-black text-gray-900">{{ $stats['pending_messages'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <p class="text-xs uppercase tracking-wider text-gray-400 font-bold mb-2">Upcoming Appointments</p>
                <p class="text-4xl font-black text-gray-900">{{ $stats['upcoming_appointments'] ?? 0 }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <p class="text-xs uppercase tracking-wider text-gray-400 font-bold mb-2">Resolved Tickets</p>
                <p class="text-4xl font-black text-gray-900">{{ $stats['resolved_tickets'] ?? 0 }}</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm mb-8">
            <h2 class="text-lg font-bold text-gray-900 mb-4">Quick Actions</h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.messages') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 transition">Manage Tickets</a>
                <a href="{{ route('admin.appointments') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200 transition">Manage Appointments</a>
                <a href="{{ route('admin.profile') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200 transition">Edit Profile</a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700">Recent Tickets</h3>
                    <a href="{{ route('admin.messages') }}" class="text-xs font-bold text-blue-600 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($recentTickets as $ticket)
                        <div class="px-6 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-gray-900 text-sm">#{{ $ticket->id }} {{ $ticket->subject }}</p>
                                <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $ticket->status === 'resolved' ? 'bg-gray-100 text-gray-500' : ($ticket->status === 'ongoing' ? 'bg-yellow-50 text-yellow-700' : 'bg-green-50 text-green-700') }}">
                                    {{ $ticket->status }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $ticket->user?->name }} {{ $ticket->user?->surname }}
                                @if($ticket->admin_id)
                                    • Assigned: {{ $ticket->admin?->name ?? 'Admin' }}
                                @else
                                    • Unassigned
                                @endif
                            </p>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-gray-500">No tickets yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700">Upcoming Appointments</h3>
                    <a href="{{ route('admin.appointments') }}" class="text-xs font-bold text-blue-600 hover:underline">View all</a>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse($upcomingAppointments as $appointment)
                        <div class="px-6 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-semibold text-gray-900 text-sm">{{ $appointment->full_name }}</p>
                                <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $appointment->status === 'cancelled' ? 'bg-red-50 text-red-600' : ($appointment->status === 'confirmed' ? 'bg-green-50 text-green-700' : 'bg-yellow-50 text-yellow-700') }}">
                                    {{ $appointment->status }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Dr. {{ $appointment->doctor?->name }} {{ $appointment->doctor?->surname }} • {{ $appointment->appointment_date->format('d M Y H:i') }}
                            </p>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-sm text-gray-500">No upcoming appointments.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
