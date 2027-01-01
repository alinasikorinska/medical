@extends('layouts.app')

@section('content')
<div id="admin-messages-root" class="min-h-screen bg-gray-50 py-10" data-active-ticket-id="{{ $activeTicket->id ?? '' }}" data-active-status="{{ $activeTicket->status ?? '' }}" data-auth-id="{{ auth()->id() }}" data-ticket-thread-url-template="{{ route('tickets.thread', ['ticket' => '__ID__']) }}" data-ticket-assign-url-template="{{ route('admin.messages.assign', ['ticket' => '__ID__']) }}" data-ticket-unassign-url-template="{{ route('admin.messages.unassign', ['ticket' => '__ID__']) }}">
    <div class="max-w-7xl mx-auto px-4">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Ticket Inbox</h1>
            <p class="text-sm text-gray-500 mt-1">Filter, assign, and reply to support tickets.</p>
        </div>

        @include('admin.partials.nav')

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

        <form method="GET" action="{{ route('admin.messages') }}" class="bg-white rounded-2xl border border-gray-100 p-4 mb-6 grid grid-cols-1 md:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Status</label>
                <select name="status" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">All statuses</option>
                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="ongoing" {{ $status === 'ongoing' ? 'selected' : '' }}>Ongoing</option>
                    <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Assignment</label>
                <select name="assignment" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="all" {{ $assignment === 'all' ? 'selected' : '' }}>All</option>
                    <option value="unassigned" {{ $assignment === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    <option value="mine" {{ $assignment === 'mine' ? 'selected' : '' }}>Assigned to me</option>
                    <option value="assigned" {{ $assignment === 'assigned' ? 'selected' : '' }}>Assigned to anyone</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Assignee</label>
                <select name="assignee_id" class="w-full rounded-xl border-gray-200 text-sm">
                    <option value="">Any assignee</option>
                    <option value="unassigned" {{ $assigneeId === 'unassigned' ? 'selected' : '' }}>Unassigned</option>
                    @foreach($admins as $adminOption)
                        <option value="{{ $adminOption->id }}" {{ (string) $assigneeId === (string) $adminOption->id ? 'selected' : '' }}>
                            {{ $adminOption->name }} {{ $adminOption->surname }}
                        </option>
                    @endforeach
                </select>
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
            <div class="md:col-span-2">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Patient Search</label>
                <input type="text" name="search" value="{{ $search }}" maxlength="255" placeholder="Name, surname, email or phone" class="w-full rounded-xl border-gray-200 text-sm">
            </div>
            <div class="md:col-span-6 flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">Apply Filters</button>
                <a href="{{ route('admin.messages') }}" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-700 text-sm font-bold hover:bg-gray-200">Reset</a>
            </div>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-1 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-100">
                    <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Tickets</h2>
                </div>
                <div class="max-h-[680px] overflow-y-auto">
                    @forelse($tickets as $ticket)
                        <a href="{{ route('admin.messages', ['ticket' => $ticket->id, 'status' => $status, 'assignment' => $assignment, 'assignee_id' => $assigneeId, 'sort_by' => $sortBy, 'sort_dir' => $sortDir, 'search' => $search]) }}"
                           class="block p-4 border-b border-gray-100 hover:bg-gray-50 {{ $activeTicket && $activeTicket->id === $ticket->id ? 'bg-blue-50' : '' }}">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <p class="font-bold text-gray-900 text-sm">#{{ $ticket->id }} {{ $ticket->subject }}</p>
                                <span class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $ticket->status === 'resolved' ? 'bg-gray-100 text-gray-500' : ($ticket->status === 'ongoing' ? 'bg-yellow-50 text-yellow-700' : 'bg-green-50 text-green-700') }}">
                                    {{ $ticket->status }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-600">{{ $ticket->user->name }} {{ $ticket->user->surname }} • {{ $ticket->user->email }}</p>
                            <p class="text-xs text-gray-400 mt-1">
                                @if($ticket->admin_id)
                                    Assigned to: {{ $ticket->admin?->name ?? 'Admin' }}
                                @else
                                    Unassigned
                                @endif
                            </p>
                            <p class="text-xs text-gray-500 mt-2 line-clamp-2">{{ $ticket->latestMessage?->body ?? 'No messages yet' }}</p>
                        </a>
                    @empty
                        <div class="p-8 text-center text-sm text-gray-500">No tickets match filters.</div>
                    @endforelse
                </div>
                <div class="p-3 border-t border-gray-100">
                    {{ $tickets->links() }}
                </div>
            </div>

            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                @if($activeTicket)
                    <div class="p-4 border-b border-gray-100 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Ticket #{{ $activeTicket->id }} - {{ $activeTicket->subject }}</h2>
                            <p class="text-xs text-gray-500">
                                {{ $activeTicket->user->name }} {{ $activeTicket->user->surname }} • {{ $activeTicket->user->email }} • {{ $activeTicket->user->phone }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="admin-ticket-status-badge" class="text-[10px] px-2 py-1 rounded-full uppercase font-bold {{ $activeTicket->status === 'resolved' ? 'bg-gray-100 text-gray-500' : ($activeTicket->status === 'ongoing' ? 'bg-yellow-50 text-yellow-700' : 'bg-green-50 text-green-700') }}">
                                {{ $activeTicket->status }}
                            </span>
                            <form id="admin-close-form" action="{{ route('admin.messages.close', $activeTicket->id) }}" method="POST" class="{{ $activeTicket->status === 'resolved' ? 'hidden' : '' }}">
                                @csrf
                                <button id="admin-close-button" type="submit" class="px-3 py-1.5 rounded-lg bg-red-500 text-white text-xs font-bold hover:bg-red-600">
                                    Close Chat
                                </button>
                            </form>
                            <form id="admin-assign-form" action="{{ route('admin.messages.assign', $activeTicket->id) }}" method="POST" class="{{ auth()->user()->can('unassign', $activeTicket) ? 'hidden' : '' }}">
                                @csrf
                                <button id="admin-assign-button" type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">
                                    Assign to me
                                </button>
                            </form>
                            <form id="admin-unassign-form" action="{{ route('admin.messages.unassign', $activeTicket->id) }}" method="POST" class="{{ auth()->user()->can('unassign', $activeTicket) ? '' : 'hidden' }}">
                                @csrf
                                <button id="admin-unassign-button" type="submit" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200">
                                    Unassign
                                </button>
                            </form>
                        </div>
                    </div>

                    <div id="admin-chat-status-notice" class="hidden mx-4 mt-4 rounded-xl border border-yellow-200 bg-yellow-50 px-3 py-2 text-xs text-yellow-700"></div>
                    <div id="admin-chat-messages" class="h-[460px] overflow-y-auto p-4 space-y-3 bg-gray-50">
                        @forelse($activeTicket->messages->sortBy('created_at') as $message)
                            <div class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                                <div class="max-w-[80%] rounded-2xl px-4 py-3 text-sm shadow-sm {{ $message->sender_id === auth()->id() ? 'bg-blue-600 text-white' : 'bg-white text-gray-800 border border-gray-100' }}">
                                    <p class="text-[10px] mb-1 {{ $message->sender_id === auth()->id() ? 'text-blue-100' : 'text-gray-400' }}">
                                        {{ $message->sender?->name ?? 'User' }} • {{ $message->created_at->format('d M Y H:i') }}
                                    </p>
                                    <p>{{ $message->body }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No messages yet in this ticket.</p>
                        @endforelse
                    </div>

                    <div class="p-4 border-t border-gray-100">
                        <form id="admin-reply-form" method="POST" action="{{ route('admin.messages.reply', $activeTicket->id) }}" class="space-y-3">
                            @csrf
                            <input type="hidden" name="status" value="{{ $status }}">
                            <input type="hidden" name="assignment" value="{{ $assignment }}">
                            <input type="hidden" name="assignee_id" value="{{ $assigneeId }}">
                            <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                            <input type="hidden" name="sort_dir" value="{{ $sortDir }}">
                            <input type="hidden" name="search" value="{{ $search }}">
                            <textarea id="admin-reply-body" name="body" rows="3" required maxlength="4000" class="w-full rounded-xl border-gray-200 text-sm" placeholder="Type admin reply..."></textarea>
                            <div class="flex justify-end">
                                <button id="admin-reply-submit" type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700">
                                    Send Reply
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="p-10 text-center text-gray-500">Select a ticket from the left column.</div>
                @endif
            </div>
        </div>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="{{ asset('js/fallback/admin-messages.js') }}"></script>
@endif

@endsection

