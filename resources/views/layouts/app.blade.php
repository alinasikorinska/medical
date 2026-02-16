<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteSettings['clinic_name'] ?? 'HealthCare Clinic' }}</title>
    @php
        $hasViteAssets = file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json'));
    @endphp
    @if($hasViteAssets)
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @endif
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-50 flex flex-col min-h-screen">
    @php
        $currentRouteName = \Illuminate\Support\Facades\Route::currentRouteName();
        $showPatientChatBubble = auth()->check()
            && auth()->user()->role === 'patient'
            && $currentRouteName !== 'dashboard';

        $quickTicket = null;
        if ($showPatientChatBubble) {
            $quickTicket = \App\Models\Ticket::where('user_id', auth()->id())
                ->with(['latestMessage', 'admin'])
                ->orderByRaw("CASE WHEN status IN ('open','ongoing') THEN 0 ELSE 1 END")
                ->latest()
                ->first();
        }
    @endphp

    <header class="bg-white shadow-sm sticky top-0 z-50" x-data="{ mobileMenuOpen: false }">
        <nav class="container mx-auto px-4 md:px-6 py-3 md:py-4">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="min-w-0 text-xl md:text-2xl font-black text-blue-600 flex items-center gap-2 leading-tight">
                    <i class="fas fa-heartbeat shrink-0"></i>
                    <span class="truncate">{{ $siteSettings['clinic_name'] ?? 'CLINIC+' }}</span>
                </a>

                <div class="hidden md:flex items-center space-x-8 font-medium text-gray-700">
                    <a href="{{ route('home') }}" class="hover:text-blue-600">Home</a>
                    <a href="{{ route('home') }}#why-us" class="hover:text-blue-600">Why Us</a>
                    <a href="{{ route('home') }}#doctors" class="hover:text-blue-600">Doctors</a>
                    <a href="{{ route('home') }}#contact" class="hover:text-blue-600">Contact</a>
                </div>

                @php
                    $dashboardUrl = route('dashboard');
                    if (auth()->check() && auth()->user()->role === 'super-admin') {
                        $dashboardUrl = route('superadmin.dashboard');
                    } elseif (auth()->check() && auth()->user()->role === 'admin') {
                        $dashboardUrl = route('admin.dashboard');
                    } elseif (auth()->check() && auth()->user()->role === 'doctor') {
                        $dashboardUrl = route('doctor.dashboard');
                    }
                @endphp

                @auth
                    <div class="hidden md:flex items-center gap-4">
                        <a href="{{ $dashboardUrl }}" class="text-gray-600 font-bold hover:text-blue-600 transition text-sm">Dashboard</a>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-red-50 text-red-600 px-4 py-2 rounded-lg font-bold hover:bg-red-100 transition flex items-center gap-2 text-sm">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </button>
                        </form>
                    </div>
                @else
                    <div class="hidden md:flex items-center">
                        <a href="/login" class="text-blue-600 font-bold mr-4">Login</a>
                        <a href="/register" class="bg-blue-600 text-white px-5 py-2 rounded-lg font-bold shadow-md shadow-blue-200">Join Us</a>
                    </div>
                @endauth

                <button type="button"
                        class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg border border-gray-200 text-gray-700"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        aria-label="Toggle navigation">
                    <svg x-show="!mobileMenuOpen" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileMenuOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div x-show="mobileMenuOpen" x-cloak class="md:hidden mt-3 border-t border-gray-100 pt-3">
                <div class="grid grid-cols-2 gap-2 text-sm font-semibold text-gray-700">
                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100">Home</a>
                    <a href="{{ route('home') }}#why-us" class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100">Why Us</a>
                    <a href="{{ route('home') }}#doctors" class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100">Doctors</a>
                    <a href="{{ route('home') }}#contact" class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100">Contact</a>
                </div>
                <div class="mt-3">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="block w-full text-center bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm">Dashboard</a>
                        <form action="{{ route('logout') }}" method="POST" class="mt-2">
                            @csrf
                            <button type="submit" class="w-full bg-red-50 text-red-600 px-4 py-2 rounded-lg font-bold text-sm">Logout</button>
                        </form>
                    @else
                        <a href="/login" class="block w-full text-center bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-bold text-sm">Login</a>
                        <a href="/register" class="block w-full text-center mt-2 bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm">Join Us</a>
                    @endauth
                </div>
            </div>
        </nav>
    </header>

    <main class="flex-grow">
        @yield('content')
    </main>

    @if($showPatientChatBubble)
        <div class="fixed bottom-5 right-5 z-50"
             x-data="{ open: false }"
             @mouseenter="if (window.innerWidth >= 768) open = true"
             @mouseleave="if (window.innerWidth >= 768) open = false">
            <div x-show="open" x-cloak class="mb-3 w-80 max-w-[calc(100vw-2.5rem)] rounded-2xl border border-gray-200 bg-white shadow-xl p-4">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-sm font-black text-gray-900">Support Chat</h4>
                    <span class="text-[10px] px-2 py-1 rounded-full font-bold uppercase {{ ($quickTicket && $quickTicket->status === 'resolved') ? 'bg-gray-100 text-gray-500' : 'bg-green-50 text-green-700' }}">
                        {{ $quickTicket?->status ?? 'new' }}
                    </span>
                </div>

                @if($quickTicket)
                    <p class="text-xs font-bold text-gray-800">
                        #{{ $quickTicket->id }} {{ \Illuminate\Support\Str::limit($quickTicket->subject ?? 'Support request', 40) }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $quickTicket->admin ? 'Assigned to: ' . trim($quickTicket->admin->name . ' ' . $quickTicket->admin->surname) : 'Waiting for assignment' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-2 line-clamp-2">
                        {{ \Illuminate\Support\Str::limit($quickTicket->latestMessage?->body ?? 'No messages yet.', 90) }}
                    </p>
                @else
                    <p class="text-xs text-gray-500">No tickets yet. Start a new chat anytime.</p>
                @endif

                <a href="{{ route('dashboard') }}#tickets"
                   class="mt-3 block text-center rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white hover:bg-blue-700">
                    Open Full Chat
                </a>
            </div>

            <button type="button"
                    @click="open = !open"
                    class="h-14 w-14 rounded-full bg-blue-600 text-white shadow-lg shadow-blue-300 hover:bg-blue-700 flex items-center justify-center">
                <i class="fas fa-comments text-lg"></i>
            </button>
        </div>
    @endif

    <footer class="bg-gray-900 text-white py-12 mt-20">
        <div class="container mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-12">
            <div>
                <h3 class="text-xl font-bold mb-4">{{ $siteSettings['clinic_name'] ?? 'CLINIC+' }}</h3>
                <p class="text-gray-400 text-sm">
                    {{ $siteSettings['clinic_description'] ?? 'Providing top-tier medical care. Your health is our only priority.' }}
                </p>
            </div>
            <div>
                <h4 class="font-bold mb-4">Quick Links</h4>
                <ul class="text-gray-400 space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white transition">Privacy Policy</a></li>
                    <li><a href="#" class="hover:text-white transition">Terms of Service</a></li>
                    <li><a href="#" class="hover:text-white transition">Emergency Care</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold mb-4">Support</h4>
                <p class="text-gray-400 text-xs mb-4">Questions? Email us:</p>
                <a href="mailto:{{ $siteSettings['contact_email'] ?? 'support@medical.local' }}" class="text-blue-400 font-bold hover:underline">
                    {{ $siteSettings['contact_email'] ?? 'support@medical.local' }}
                </a>
                <p class="text-gray-400 text-xs mt-4 mb-1">Or call us:</p>
                <a href="tel:{{ preg_replace('/\s+/', '', $siteSettings['contact_phone'] ?? '+1234567890') }}" class="text-blue-400 font-bold hover:underline">
                    {{ $siteSettings['contact_phone'] ?? '+1 (234) 567-890' }}
                </a>
            </div>
        </div>
        <div class="text-center text-gray-500 text-xs mt-12 border-t border-gray-800 pt-8">
            &copy; {{ date('Y') }} {{ $siteSettings['clinic_name'] ?? 'Clinic+' }} Medical Group. All rights reserved.
        </div>
    </footer>

</body>
</html>
