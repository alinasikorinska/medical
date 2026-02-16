<div class="bg-white rounded-2xl border border-gray-100 p-2 mb-6">
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            Dashboard
        </a>
        <a href="{{ route('admin.messages') }}" class="px-4 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('admin.messages*') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            Tickets
        </a>
        <a href="{{ route('admin.appointments') }}" class="px-4 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('admin.appointments*') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            Appointments
        </a>
        <a href="{{ route('admin.profile') }}" class="px-4 py-2 rounded-xl text-sm font-bold transition {{ request()->routeIs('admin.profile*') ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
            Profile
        </a>
    </div>
</div>
