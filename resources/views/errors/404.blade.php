@extends('layouts.app')

@section('content')
<section class="min-h-[70vh] flex items-center">
    <div class="max-w-4xl mx-auto px-6 py-16 w-full">
        <div class="bg-white border border-gray-100 rounded-3xl shadow-sm p-8 md:p-12">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-14 h-14 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center">
                    <i class="fas fa-heartbeat text-xl"></i>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-widest font-bold text-red-500">404 Error</p>
                    <h1 class="text-3xl md:text-4xl font-black text-gray-900">Page Not Found</h1>
                </div>
            </div>

            <p class="text-gray-600 max-w-2xl">
                The page you are looking for does not exist, was moved, or the link is outdated.
                You can return to the homepage or continue browsing doctors.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('home') }}"
                   class="px-5 py-3 rounded-xl bg-blue-600 text-white font-bold text-sm hover:bg-blue-700 transition">
                    Go Home
                </a>
                <a href="{{ route('home') }}#doctors"
                   class="px-5 py-3 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm hover:bg-gray-200 transition">
                    Browse Doctors
                </a>
                <a href="{{ route('home') }}#contact"
                   class="px-5 py-3 rounded-xl bg-gray-100 text-gray-700 font-bold text-sm hover:bg-gray-200 transition">
                    Contact Us
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
