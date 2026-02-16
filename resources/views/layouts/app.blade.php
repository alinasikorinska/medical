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

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center">
            <a href="{{ route('home') }}" class="text-2xl font-black text-blue-600 flex items-center gap-2">
                <i class="fas fa-heartbeat"></i> 
                {{ $siteSettings['clinic_name'] ?? 'CLINIC+' }}
            </a>

            <div class="hidden md:flex space-x-8 font-medium text-gray-700">
                <a href="{{ route('home') }}" class="hover:text-blue-600">Home</a>
                <a href="{{ route('home') }}#doctors" class="hover:text-blue-600">Doctors</a>
                <a href="{{ route('home') }}#about" class="hover:text-blue-600">Why Us</a>
                <a href="{{ route('home') }}#contact" class="hover:text-blue-600">Contact</a>
            </div>

            <div>
                @auth
                    <div class="flex items-center gap-4">
                        @php
                            $dashboardUrl = route('dashboard');
                            if (auth()->user()->role === 'super-admin') {
                                $dashboardUrl = route('superadmin.dashboard');
                            } elseif (auth()->user()->role === 'admin') {
                                $dashboardUrl = route('admin.dashboard');
                            } elseif (auth()->user()->role === 'doctor') {
                                $dashboardUrl = route('doctor.dashboard');
                            }
                        @endphp
                        <a href="{{ $dashboardUrl }}" class="text-gray-600 font-bold hover:text-blue-600 transition text-sm">Dashboard</a>
                        
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-red-50 text-red-600 px-4 py-2 rounded-lg font-bold hover:bg-red-100 transition flex items-center gap-2 text-sm">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </button>
                        </form>
                    </div>
                @else
                    <a href="/login" class="text-blue-600 font-bold mr-4">Login</a>
                    <a href="/register" class="bg-blue-600 text-white px-5 py-2 rounded-lg font-bold shadow-md shadow-blue-200">Join Us</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="flex-grow">
        @yield('content')
    </main>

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
