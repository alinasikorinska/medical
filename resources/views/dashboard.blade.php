@extends('layouts.app')

@section('content')
<div id="patient-chat-root" class="min-h-screen bg-gray-50/50 py-12" data-auth-id="{{ auth()->id() }}" data-active-ticket-id="{{ $activeTicket->id ?? '' }}" data-active-ticket-status="{{ $activeTicket->status ?? '' }}" data-message-store-url="{{ route('messages.store') }}" data-ticket-thread-url-template="{{ route('tickets.thread', ['ticket' => '__ID__']) }}" data-ticket-close-url-template="{{ route('tickets.close', ['ticket' => '__ID__']) }}" data-csrf-token="{{ csrf_token() }}">
    <div class="max-w-7xl mx-auto px-4">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-4">
            <div>
                <h1 class="text-4xl font-black text-gray-900 tracking-tight">Dashboard</h1>
                <p class="text-gray-500 font-medium">Welcome back, <span class="text-blue-600">{{ auth()->user()->name }}</span>! Here is your health overview.</p>
            </div>
            <div class="flex -space-x-2">
                <div class="bg-white p-2 rounded-2xl shadow-sm border border-gray-100 flex items-center px-4">
                    <span class="flex h-3 w-3 rounded-full bg-green-500 mr-2"></span>
                    <span class="text-sm font-bold text-gray-700">Account Active</span>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="mb-6 rounded-2xl border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm font-medium text-yellow-700">
                {{ session('warning') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3">
                <ul class="list-disc pl-5 text-sm text-red-700 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 space-y-6"
                 x-data="{
                    tab: 'appointments',
                    init() {
                        if (window.location.hash === '#tickets') this.tab = 'tickets';
                        if (window.location.hash === '#profile') this.tab = 'profile';
                    },
                    setTab(nextTab) {
                        this.tab = nextTab;
                        if (nextTab === 'tickets') {
                            history.replaceState(null, '', '#tickets');
                            return;
                        }
                        if (nextTab === 'profile') {
                            history.replaceState(null, '', '#profile');
                            return;
                        }
                        history.replaceState(null, '', window.location.pathname + window.location.search);
                    }
                 }">
    <div class="flex p-1 bg-gray-100 rounded-2xl w-fit mb-6">
        <button @click="setTab('appointments')" 
                :class="tab === 'appointments' ? 'bg-white shadow-sm text-blue-600' : 'text-gray-500'" 
                class="px-8 py-2.5 rounded-xl font-bold text-sm transition-all duration-200">
            Appointments
        </button>
        <button @click="setTab('tickets')" 
                :class="tab === 'tickets' ? 'bg-white shadow-sm text-blue-600' : 'text-gray-500'" 
                class="px-8 py-2.5 rounded-xl font-bold text-sm transition-all duration-200">
            Support History
        </button>
        @if(auth()->user()->role === 'patient')
            <button @click="setTab('profile')" 
                    :class="tab === 'profile' ? 'bg-white shadow-sm text-blue-600' : 'text-gray-500'" 
                    class="px-8 py-2.5 rounded-xl font-bold text-sm transition-all duration-200">
                Update Profile
            </button>
        @endif
    </div>

    <div x-show="tab === 'appointments'" x-transition>
        @forelse($appointments as $app)
            <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm mb-4 flex items-center gap-6">
                <div class="bg-blue-50 text-blue-600 w-16 h-16 rounded-2xl flex flex-col items-center justify-center shrink-0">
                    <span class="text-xl font-black">{{ $app->appointment_date->format('d') }}</span>
                    <span class="text-[10px] font-bold uppercase">{{ $app->appointment_date->format('M') }}</span>
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-gray-900">Dr. {{ $app->doctor->name }} {{ $app->doctor->surname }}</h3>
                    <p class="text-gray-500 text-xs">{{ $app->appointment_date->format('H:i A') }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 bg-gray-100 text-gray-600 text-[10px] font-bold rounded-full uppercase">{{ $app->status }}</span>
                    @if(!in_array(strtolower($app->status), ['cancelled', 'completed']))
                        <form action="{{ route('appointments.cancel', $app->id) }}" method="POST" onsubmit="return confirm('Cancel this appointment?')">
                            @csrf
                            <button type="submit" class="px-3 py-1 bg-red-50 text-red-600 text-[10px] font-bold rounded-full uppercase hover:bg-red-100 transition">
                                Cancel
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-3xl p-12 border-2 border-dashed border-gray-200 text-center">
                <p class="text-gray-500 font-medium">No appointments scheduled yet.</p>
            </div>
        @endforelse
    </div>

    @if(auth()->user()->role === 'patient')
        <div x-show="tab === 'profile'" x-transition>
            <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm">
                <h2 class="text-xl font-bold text-gray-800 mb-1">Update Profile</h2>
                <p class="text-xs text-gray-500 mb-6">You can update first name, surname, phone, and profile picture. Email cannot be changed.</p>

                <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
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
    @endif

   <div x-show="tab === 'tickets'" x-transition>
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl font-bold text-gray-800">Your Support Tickets</h2>
        <button onclick="startNewTicket()" class="text-sm font-bold text-blue-600 hover:underline">New Ticket +</button>
    </div>
    <div id="tickets-list">
        @forelse($tickets as $ticket)
            <div data-ticket-id="{{ $ticket->id }}" onclick="loadTicket({{ $ticket->id }})" 
                 class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:border-blue-300 cursor-pointer transition-all flex items-center justify-between group mb-3">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $ticket->status === 'resolved' ? 'bg-gray-100 text-gray-400' : 'bg-blue-50 text-blue-600' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors">{{ $ticket->subject }}</h4>
                        <p class="text-[10px] text-gray-400">ID: #{{ $ticket->id }} • {{ $ticket->created_at->diffForHumans() }}</p>
                    </div>
                </div>
                <span class="px-2 py-1 rounded-md text-[10px] font-bold uppercase {{ $ticket->status === 'resolved' ? 'bg-gray-100 text-gray-500' : 'bg-green-50 text-green-600' }}">
                    {{ $ticket->status }}
                </span>
            </div>
        @empty
            <div id="no-tickets-placeholder" class="bg-white rounded-3xl p-12 border-2 border-dashed border-gray-200 text-center">
                <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-3">
                    <!-- icon -->
                </div>
                <p class="text-gray-500 font-medium">No tickets created yet.</p>
                <p class="text-gray-400 text-xs mt-1">Send a message in the chat to start one!</p>
            </div>
        @endforelse
    </div>
</div>
            </div>
        <div class="lg:col-span-1">
    <div class="bg-white rounded-3xl shadow-xl shadow-blue-900/5 border border-gray-100 overflow-hidden sticky top-8">
        <div class="bg-blue-600 p-6 flex justify-between items-center">
    <div>
        <h3 class="text-white font-bold text-xl flex items-center">
            <span class="relative flex h-3 w-3 mr-3">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-white"></span>
            </span>
            Support Chat
        </h3>
        <p class="text-blue-100 text-xs mt-1">Average response time: 5 mins</p>
        <div id="ticket-agent-info" class="mt-2 text-[11px] text-blue-100">
            No agent assigned yet.
        </div>
    </div>

    <button id="patient-close-chat-btn" type="button" class="bg-white/20 hover:bg-red-500 text-white text-[10px] font-bold px-3 py-1.5 rounded-lg transition-all uppercase hidden">
        Close Chat
    </button>
    <button id="patient-new-ticket-btn" type="button" onclick="startNewTicket()" class="bg-white text-blue-600 text-[10px] font-bold px-3 py-1.5 rounded-lg hover:bg-blue-50 transition-all uppercase hidden">
        New Ticket +
    </button>
</div>

        <div class="h-[450px] flex flex-col">
            <div id="chat-status-notice" class="hidden mx-4 mt-4 rounded-xl border border-yellow-200 bg-yellow-50 px-3 py-2 text-xs text-yellow-700"></div>
            <div id="chat-messages" class="flex-1 p-6 overflow-y-auto space-y-4 bg-gray-50/50">
                <div class="flex items-center justify-center h-full">
                    <p class="text-gray-400 text-sm">Loading chat...</p>
                </div>
            </div>

            <div class="p-4 bg-white border-t border-gray-100">
                <form id="chat-form">
                    @csrf
                    <div class="relative">
                        <input type="text" id="chat-input" placeholder="Type your message..." required maxlength="4000"
                            class="w-full bg-gray-100 border-none rounded-2xl py-3 pl-4 pr-12 text-sm focus:ring-2 focus:ring-blue-600 outline-none">
                        <button type="submit" class="absolute right-2 top-1.5 p-1.5 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="{{ asset('js/fallback/patient-dashboard.js') }}"></script>
@endif

@endsection

