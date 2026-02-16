@extends('layouts.app')

@section('content')

<section id="about" class="py-16 bg-white">
    <div class="container mx-auto px-6 flex flex-col md:flex-row items-center gap-12">
        <div class="md:w-1/2">
            <span class="text-blue-600 font-bold uppercase tracking-widest text-sm">Welcome to {{ $siteSettings['clinic_name'] ?? 'Clinic+' }}</span>
            <h1 class="text-4xl md:text-5xl font-black text-gray-900 mt-4 leading-tight">
                Modern Healthcare <br><span class="text-blue-600">Tailored to You.</span>
            </h1>
            <p class="text-gray-600 mt-6 text-lg">
                {{ $siteSettings['clinic_description'] ?? 'We combine cutting-edge medical technology with compassionate care.' }}
            </p>
            <div class="mt-8 flex gap-4">
                <div class="flex items-center gap-2">
                    <i class="fas fa-check-circle text-green-500"></i>
                    <span class="font-semibold">24/7 Emergency</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fas fa-check-circle text-green-500"></i>
                    <span class="font-semibold">Expert Doctors</span>
                </div>
            </div>
        </div>
        <div class="md:w-1/2">
            <div class="relative">
                <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=800&q=80" 
                     alt="Our Clinic" class="rounded-2xl shadow-2xl relative z-10">
                <div class="absolute -bottom-6 -left-6 bg-blue-600 text-white p-6 rounded-xl shadow-lg z-20 hidden lg:block">
                    <p class="text-3xl font-bold">15+</p>
                    <p class="text-sm">Years of Excellence</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="why-us" class="py-14 bg-gradient-to-b from-white to-blue-50/40">
    <div class="container mx-auto px-6">
        <div class="text-center mb-10">
            <h2 class="text-3xl font-bold text-gray-900">Why Patients Choose Us</h2>
            <p class="text-gray-500 mt-2">Clear communication, reliable scheduling, and specialist-first care.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3 class="font-bold text-gray-900">Smart Scheduling</h3>
                <p class="text-sm text-gray-500 mt-2">Only real available slots are shown. Cancellations free slots instantly.</p>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                    <i class="fas fa-user-md"></i>
                </div>
                <h3 class="font-bold text-gray-900">Verified Specialists</h3>
                <p class="text-sm text-gray-500 mt-2">Browse detailed profiles, patient reviews, and doctor-specific schedules.</p>
            </div>
            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mb-4">
                    <i class="fas fa-comments"></i>
                </div>
                <h3 class="font-bold text-gray-900">Real Support Tickets</h3>
                <p class="text-sm text-gray-500 mt-2">Patients get assigned agents and track conversations from dashboard chat.</p>
            </div>
        </div>
    </div>
</section>

<section id="doctors" class="py-20 bg-gray-50">
    <div class="container mx-auto px-6">
        <div class="text-center mb-16">
            <h2 class="text-3xl font-bold text-gray-900">Meet Our Specialists</h2>
            <p class="text-gray-500 mt-2">Book an appointment with our world-class medical team</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-10">
            @forelse($doctors as $doctor)
                @php
                    $doctorImage = $doctor->profile_picture
                        ? asset('storage/' . str_replace('\\', '/', $doctor->profile_picture))
                        : 'https://ui-avatars.com/api/?name=' . urlencode('Dr. ' . trim(($doctor->name ?? '') . ' ' . ($doctor->surname ?? ''))) . '&background=e2e8f0&color=1e293b&size=512';
                    $fallbackImage = 'https://ui-avatars.com/api/?name=' . urlencode('Dr. ' . trim(($doctor->name ?? '') . ' ' . ($doctor->surname ?? ''))) . '&background=e2e8f0&color=1e293b&size=512';
                @endphp
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300 group">
                    <div class="relative overflow-hidden">
                        <img src="{{ $doctorImage }}" 
                             alt="Dr. {{ $doctor->name }}" 
                             onerror="this.onerror=null;this.src='{{ $fallbackImage }}';"
                             class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500">
                        {{-- Review badge removed as requested --}}
                    </div>
                    
                    <div class="p-6">
                        <div class="flex flex-wrap gap-1 mb-3">
                            @if($doctor->doctorProfile && $doctor->doctorProfile->specialties->count() > 0)
                                @foreach($doctor->doctorProfile->specialties as $specialty)
                                    <span class="px-2 py-0.5 bg-blue-50 text-blue-600 rounded text-[10px] font-bold uppercase tracking-wider">
                                        {{ $specialty->name }}
                                    </span>
                                @endforeach
                            @else
                                <span class="text-xs text-gray-400">General Practitioner</span>
                            @endif
                        </div>
                        
                        <h3 class="text-xl font-bold text-gray-900 italic">Dr. {{ $doctor->name }} {{ $doctor->surname }}</h3>
                        <p class="text-gray-500 text-sm mt-2 line-clamp-2">
                            {{ $doctor->doctorProfile?->bio ?? 'Ready to provide expert medical advice.' }}
                        </p>
                        
                        <div class="mt-6 flex items-center justify-between border-t border-gray-50 pt-4">
                            <span class="text-blue-600 font-bold">${{ $doctor->doctorProfile?->price_per_visit ?? '0' }} / visit</span>
                            <a href="{{ route('doctor.profile', $doctor->id) }}" 
                               class="bg-gray-900 text-white text-sm px-4 py-2 rounded-lg font-bold hover:bg-blue-600 transition">
                                View Profile
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white p-12 rounded-3xl border-2 border-dashed border-gray-200 text-center">
                    <p class="text-gray-400 text-lg">No doctors are currently available.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section id="contact" class="py-20 bg-white">
    <div class="container mx-auto px-6 max-w-5xl">
        <div class="bg-blue-600 rounded-3xl p-8 md:p-12 shadow-2xl flex flex-col md:flex-row gap-12 text-white">
            <div class="md:w-1/3">
                <h2 class="text-3xl font-bold">Get In Touch</h2>
                <p class="mt-4 text-blue-100 leading-relaxed">Have questions? Send us a message and we'll respond within 24 hours.</p>
                
                <div class="mt-8 space-y-4">
                    <div class="flex items-center gap-4">
                        <i class="fas fa-phone bg-blue-500 p-3 rounded-full"></i>
                        <span>{{ $siteSettings['contact_phone'] ?? '+1 (234) 567-890' }}</span>
                    </div>
                    <div class="flex items-center gap-4">
                        <i class="fas fa-envelope bg-blue-500 p-3 rounded-full"></i>
                        <span>{{ $siteSettings['contact_email'] ?? 'support@medical.local' }}</span>
                    </div>
                </div>
            </div>
            
            <div class="md:w-2/3 bg-white rounded-2xl p-8 text-gray-900">
                @if(session('success'))
                    <div class="bg-green-100 text-green-700 p-4 rounded-xl mb-4 font-bold">
                        {{ session('success') }}
                    </div>
                @endif
                @if(session('warning'))
                    <div class="bg-yellow-100 text-yellow-700 p-4 rounded-xl mb-4 font-bold">
                        {{ session('warning') }}
                    </div>
                @endif

                <form action="{{ route('contact.send') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold mb-1">Full Name</label>
                            <input type="text" name="name" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 p-3 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-bold mb-1">Email</label>
                            <input type="email" name="email" required maxlength="255" class="w-full bg-gray-50 border border-gray-200 p-3 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1">Message</label>
                        <textarea name="message" rows="4" required maxlength="5000" class="w-full bg-gray-50 border border-gray-200 p-3 rounded-xl focus:ring-2 focus:ring-blue-500 outline-none"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white font-black py-4 rounded-xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition">
                        SEND MESSAGE
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

@endsection
