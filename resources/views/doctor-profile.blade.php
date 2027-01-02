@extends('layouts.app')

@section('content')
@php
    // Values typed before an error. A tampered form can send a list, which can't be printed as text.
    $oldText = fn (string $field): string => is_scalar($value = old($field)) ? (string) $value : '';
@endphp
@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="{{ asset('css/fallback/doctor-profile.css') }}">
@endif

<div id="doctor-profile-root"
     class="max-w-6xl mx-auto px-4 py-8"
     data-doctor-id="{{ $doctor->id }}"
     data-working-days='@json($doctor->doctorProfile->working_days)'
     data-blocked-dates='@json($blockedDates ?? [])'>
    <a href="/" class="flex items-center text-blue-600 hover:text-blue-800 mb-8 transition group">
        <svg class="w-4 h-4 mr-2 transform group-hover:-translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Back to Specialist List
    </a>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-8 mb-8">
        <div class="flex flex-col md:flex-row items-center gap-8">
            <div class="relative">
                <img src="{{ $doctor->profile_picture_url ?: 'https://ui-avatars.com/api/?name='.urlencode($doctor->name).'&background=random' }}"
                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($doctor->name . ' ' . $doctor->surname) }}&background=e2e8f0&color=1e293b&size=512';"
                     class="w-48 h-48 rounded-2xl object-cover shadow-lg border-4 border-white">
                <div class="absolute -bottom-2 -right-2 bg-green-500 w-6 h-6 rounded-full border-4 border-white" title="Available for booking"></div>
            </div>
            
            <div class="flex-1 text-center md:text-left">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-4xl font-extrabold text-gray-900">Dr. {{ $doctor->name }} {{ $doctor->surname }}</h1>
                        <div class="flex flex-wrap gap-2 mt-3 justify-center md:justify-start">
                            @foreach($doctor->doctorProfile->specialties as $spec)
                                <span class="px-3 py-1 bg-blue-50 text-blue-600 text-xs font-bold uppercase tracking-wider rounded-full border border-blue-100">
                                    {{ $spec->name }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="bg-blue-600 px-6 py-3 rounded-2xl shadow-lg shadow-blue-100">
                        <p class="text-sm text-blue-100 font-bold uppercase tracking-wider">Visit Fee</p>
                        <p class="text-2xl font-black text-white">${{ $doctor->doctorProfile->price_per_visit }}</p>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap justify-center md:justify-start gap-4 text-sm text-gray-500">
                    <div class="flex items-center px-4 py-2 bg-gray-50 rounded-full">
                        <svg class="w-4 h-4 mr-2 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        {{ $doctor->doctorProfile->experience_years }} Years Experience
                    </div>
                    <div class="flex items-center px-4 py-2 bg-gray-50 rounded-full">
                        <svg class="w-4 h-4 mr-2 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Verified Specialist
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100">
                <h3 class="text-2xl font-bold text-gray-900 mb-4">About the Doctor</h3>
                <p class="text-gray-600 leading-relaxed">{{ $doctor->doctorProfile->bio ?? 'No biography available.' }}</p>
            </div>
            
            <div class="space-y-6">
            <h3 class="text-2xl font-bold text-gray-900 flex items-center justify-between">
                <div class="flex items-center">
                    Patient Reviews 
                    <span class="ml-3 text-sm font-normal text-gray-400">({{ $doctor->reviews->count() }})</span>
                </div>
                @if($doctor->reviews->count() > 0)
                    <div class="flex items-center bg-yellow-50 px-4 py-2 rounded-xl">
                        <svg class="w-5 h-5 text-yellow-400 mr-2 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                        <span class="font-black text-yellow-700 text-lg">{{ $doctor->averageRating() }}</span>
                    </div>
                @endif
            </h3>

            @php
                $reviewErrors = collect(['rating', 'comment', 'status', 'moderation_reason'])->flatMap(fn ($field) => $errors->get($field));
            @endphp
            @if($reviewErrors->isNotEmpty())
                <div data-flash-message role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
                    @foreach($reviewErrors as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @auth
                @php
                    $userReview = $doctor->reviews->where('user_id', auth()->id())->first();
                @endphp

                @if($userReview)
                    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 flex items-center justify-between">
                        <div class="flex items-center text-gray-600">
                            <svg class="w-5 h-5 mr-2 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                            <span class="text-sm font-medium">You have already reviewed this specialist.</span>
                        </div>
                    </div>
                @elseif(!$canReview)
                    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 mb-8 text-sm text-gray-600">
                        Reviews can be left by patients after an appointment with this specialist.
                    </div>
                @else
                    <div class="bg-blue-50 p-6 rounded-3xl border border-blue-100 mb-8">
                        <h4 class="font-bold text-blue-900 mb-4">Share your experience</h4>
                        <form action="{{ route('reviews.store', $doctor->id) }}" method="POST">
                            @csrf
                            <div class="flex gap-4 mb-4">
                                <select name="rating" required class="bg-white border-none rounded-xl p-2 text-sm font-bold text-blue-600 outline-none ring-2 ring-blue-100">
                                    <option value="5" @selected($oldText('rating') == 5)>5 Stars ★★★★★</option>
                                    <option value="4" @selected($oldText('rating') == 4)>4 Stars ★★★★</option>
                                    <option value="3" @selected($oldText('rating') == 3)>3 Stars ★★★</option>
                                    <option value="2" @selected($oldText('rating') == 2)>2 Stars ★★</option>
                                    <option value="1" @selected($oldText('rating') == 1)>1 Star ★</option>
                                </select>
                            </div>
                            <textarea name="comment" required rows="3" maxlength="500"
                                class="w-full border-none rounded-2xl p-4 text-sm outline-none focus:ring-2 focus:ring-blue-500 mb-4" 
                                placeholder="How was your visit?">{{ $oldText('comment') }}</textarea>
                            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-xl font-bold text-sm hover:bg-blue-700 transition">
                                Post Review
                            </button>
                        </form>
                    </div>
                @endif
            @else
                <div class="text-center py-6 bg-gray-50 rounded-3xl border border-dashed border-gray-200">
                    <a href="/login" class="text-blue-600 font-bold hover:underline italic">Please login to leave a review</a>
                </div>
            @endauth
    <div class="space-y-4 review-scroll">
    @foreach($doctor->reviews as $review)
        <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm">
            <div class="flex justify-between items-start mb-4">
                <div class="flex items-center">
                    @php
                        $reviewUser = $review->user;
                        $avatarPath = $reviewUser->profile_picture_url;
                        $initials = strtoupper(
                            substr($reviewUser->name ?? '', 0, 1) .
                            substr($reviewUser->surname ?? '', 0, 1)
                        );
                        if ($initials === '') {
                            $initials = 'U';
                        }
                    @endphp
                    @if($avatarPath)
                        <img src="{{ $avatarPath }}" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode(($reviewUser->name ?? '') . ' ' . ($reviewUser->surname ?? '')) }}&background=e2e8f0&color=1e293b&size=128';" class="w-10 h-10 rounded-full mr-3 object-cover">
                    @else
                        <div class="w-10 h-10 rounded-full mr-3 bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-xs font-bold">
                            {{ $initials }}
                        </div>
                    @endif
                    <div>
                        <h5 class="font-bold text-gray-900">{{ $review->user->name }}</h5>
                        <p class="text-xs text-gray-400">{{ $review->created_at->diffForHumans() }}</p>
                        @if($review->status === 'hidden' && auth()->user()?->can('moderate', $review))
                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold uppercase rounded bg-gray-100 text-gray-600">Hidden</span>
                        @endif
                    </div>
                </div>
                <div class="flex text-yellow-400">
                    @for($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 {{ $i <= $review->rating ? 'fill-current' : 'text-gray-200' }}" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                    @endfor
                </div>
            </div>
            <p class="text-gray-600 text-sm leading-relaxed">{{ $review->comment }}</p>
            @can('moderate', $review)
                <form action="{{ route('reviews.status', $review->id) }}" method="POST" class="mt-4 flex flex-col md:flex-row md:items-center gap-2">
                    @csrf
                    <select name="status" class="rounded-lg border-gray-200 text-xs font-semibold">
                        <option value="visible" {{ $review->status === 'visible' ? 'selected' : '' }}>Visible</option>
                        <option value="hidden" {{ $review->status === 'hidden' ? 'selected' : '' }}>Hidden</option>
                    </select>
                    <input type="text" name="moderation_reason" value="{{ $oldText('moderation_reason') }}" maxlength="500" placeholder="Reason (optional if hidden)" class="flex-1 rounded-lg border-gray-200 text-xs">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-gray-100 text-gray-700 text-xs font-bold hover:bg-gray-200">
                        Update Review
                    </button>
                </form>
                @can('delete', $review)
                    <form action="{{ route('reviews.delete', $review->id) }}" method="POST" class="mt-2" onsubmit="return confirm('Delete this review permanently? This action cannot be undone.');">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-600 text-xs font-bold hover:bg-red-100">
                            Delete Permanently
                        </button>
                    </form>
                @endcan
            @endcan
        </div>
    @endforeach
</div>
</div>

        </div>

        <div class="lg:col-span-1">
            <div class="bg-white p-8 rounded-3xl shadow-xl border border-blue-50 sticky top-8">
                <h3 class="text-2xl font-bold text-gray-900 mb-6">Schedule Visit</h3>
                
                @php
                    $bookingErrors = collect(['doctor', 'patient_name', 'patient_email', 'patient_phone', 'notes', 'appointment_date', 'appointment_time'])->flatMap(fn ($field) => $errors->get($field));
                @endphp
                @if($bookingErrors->isNotEmpty())
                    <div data-flash-message role="alert" class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm">
                        @foreach($bookingErrors as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                <form action="{{ route('appointments.book', $doctor->id) }}" method="POST" id="appointmentForm" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Patient Details</label>
                        <input type="text" name="patient_name" value="{{ $oldText('patient_name') }}" required maxlength="255" class="w-full border-gray-200 rounded-xl p-3 mb-3 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="Full Name">
                        <input type="email" name="patient_email" value="{{ $oldText('patient_email') }}" required maxlength="255" class="w-full border-gray-200 rounded-xl p-3 mb-3 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="Email Address">
                        <input type="tel" name="patient_phone" value="{{ $oldText('patient_phone') }}" required minlength="7" maxlength="25" pattern="^[0-9+\-\s()]+$" inputmode="tel" title="Use digits and + - ( ) only" class="w-full border-gray-200 rounded-xl p-3 focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="Phone Number">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Notes / Complaints (Optional)</label>
                        <textarea name="notes" rows="3" maxlength="2000" class="w-full border-gray-200 rounded-xl p-3 bg-white focus:ring-blue-500 focus:border-blue-500 outline-none" placeholder="Tell the doctor your symptoms, concerns, or preferences...">{{ $oldText('notes') }}</textarea>
                    </div>

                    <div class="pt-4">
                        <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Appointment Date</label>
                        <input type="text" id="date_picker" name="appointment_date" value="{{ $oldText('appointment_date') }}" required placeholder="Select a date" 
                               class="w-full border-gray-200 rounded-xl p-3 bg-gray-50 cursor-pointer outline-none">
                    </div>

                    <div>
    <label class="block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2">Available Slots</label>
    <select id="time_slot_container" name="appointment_time" data-old-time="{{ $oldText('appointment_time') }}" required disabled
            class="w-full border-gray-200 rounded-xl p-3 bg-gray-100 cursor-not-allowed outline-none">
        <option value="">Select a date first</option>
    </select>
</div>

                    <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-2xl font-bold text-lg hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all active:scale-95 mt-4">
                        Book Appointment
                    </button>
                    <p class="text-center text-xs text-gray-400 mt-4">Safe & secure booking process.</p>
                </form>
                @if(session('success'))
    <div data-flash-message class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4">
        {{ session('success') }}
    </div>
@endif
                @if(session('warning'))
    <div data-flash-message class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-xl mb-4">
        {{ session('warning') }}
    </div>
@endif
            </div>
        </div>
    </div>
</div>

@if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="{{ asset('js/fallback/doctor-profile.js') }}"></script>
@endif
@endsection
