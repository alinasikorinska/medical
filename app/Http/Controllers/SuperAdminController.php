<?php

namespace App\Http\Controllers;

use App\Models\DoctorProfile;
use App\Models\DoctorTimeOff;
use App\Models\Setting;
use App\Models\Specialty;
use App\Models\User;
use App\Mail\DoctorTimeOffStatusMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SuperAdminController extends Controller
{
    public function index()
    {
        $doctorCount = User::where('role', 'doctor')->count();
        $adminCount = User::where('role', 'admin')->count();
        $patientCount = User::where('role', 'patient')->count();

        return view('superadmin.dashboard', compact('doctorCount', 'adminCount', 'patientCount'));
    }

    public function doctors()
    {
        $doctors = User::where('role', 'doctor')
            ->with(['doctorProfile.specialties'])
            ->latest()
            ->paginate(10);

        $specialties = Specialty::orderBy('name')->get();
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        return view('superadmin.doctors', compact('doctors', 'specialties', 'days'));
    }

    public function admins()
    {
        $admins = User::where('role', 'admin')
            ->latest()
            ->paginate(10);

        return view('superadmin.admins', compact('admins'));
    }

    public function timeOffRequests(Request $request)
    {
        $query = DoctorTimeOff::query()
            ->with(['doctorProfile.user', 'approver'])
            ->latest('start_at');

        if ($request->filled('doctor_id')) {
            $doctorId = (int) $request->doctor_id;
            $query->whereHas('doctorProfile', function ($q) use ($doctorId) {
                $q->where('user_id', $doctorId);
            });
        }

        if ($request->filled('date')) {
            $date = $request->date;
            $query->whereDate('start_at', '<=', $date)
                ->whereDate('end_at', '>=', $date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->paginate(20)->withQueryString();
        $doctors = User::where('role', 'doctor')->orderBy('name')->orderBy('surname')->get(['id', 'name', 'surname']);

        return view('superadmin.timeoff', compact('requests', 'doctors'));
    }

    public function settings()
    {
        $settings = Setting::whereIn('key', ['clinic_name', 'contact_email', 'contact_phone'])
            ->pluck('value', 'key')
            ->all();

        return view('superadmin.settings', compact('settings'));
    }

    public function profile()
    {
        return view('superadmin.profile');
    }

    public function storeDoctor(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone'],
            'password' => 'required|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
            'bio' => 'nullable|string|max:4000',
            'experience_years' => 'required|integer|min:0|max:80',
            'price_per_visit' => 'required|numeric|min:0|max:999999.99',
            'slot_duration_minutes' => 'required|integer|min:5|max:240',
            'working_days' => 'required|array|min:1',
            'working_days.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'day_start' => 'array',
            'day_end' => 'array',
            'specialties' => 'nullable|array',
            'specialties.*' => 'exists:specialties,id',
            'use_new_specialty' => 'nullable|boolean',
            'new_specialty_name' => 'nullable|string|max:100',
        ]);

        $workingDays = $this->buildWorkingDaysArray($request, $validated['working_days']);

        $userData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'doctor',
        ];

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $userData['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        $doctor = User::create($userData);

        $profile = DoctorProfile::create([
            'user_id' => $doctor->id,
            'bio' => $validated['bio'] ?? null,
            'experience_years' => (int) $validated['experience_years'],
            'price_per_visit' => $validated['price_per_visit'],
            'slot_duration_minutes' => (int) $validated['slot_duration_minutes'],
            'working_days' => $workingDays,
        ]);

        $profile->specialties()->sync($this->resolveSpecialtyIds($request, $validated));

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor created successfully.');
    }

    public function updateDoctor(Request $request, User $doctor)
    {
        if ($doctor->role !== 'doctor') {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $doctor->id,
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $doctor->id],
            'password' => 'nullable|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
            'bio' => 'nullable|string|max:4000',
            'experience_years' => 'required|integer|min:0|max:80',
            'price_per_visit' => 'required|numeric|min:0|max:999999.99',
            'slot_duration_minutes' => 'required|integer|min:5|max:240',
            'working_days' => 'required|array|min:1',
            'working_days.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'day_start' => 'array',
            'day_end' => 'array',
            'specialties' => 'nullable|array',
            'specialties.*' => 'exists:specialties,id',
            'use_new_specialty' => 'nullable|boolean',
            'new_specialty_name' => 'nullable|string|max:100',
        ]);

        $workingDays = $this->buildWorkingDaysArray($request, $validated['working_days']);
        $doctorData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (!empty($validated['password'])) {
            $doctorData['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('profile_picture')) {
            if ($doctor->profile_picture && Storage::disk($this->avatarDisk())->exists($doctor->profile_picture)) {
                Storage::disk($this->avatarDisk())->delete($doctor->profile_picture);
            }
            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $doctorData['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        $doctor->update($doctorData);

        $profile = $doctor->doctorProfile ?: new DoctorProfile(['user_id' => $doctor->id]);
        $profile->fill([
            'bio' => $validated['bio'] ?? null,
            'experience_years' => (int) $validated['experience_years'],
            'price_per_visit' => $validated['price_per_visit'],
            'slot_duration_minutes' => (int) $validated['slot_duration_minutes'],
            'working_days' => $workingDays,
        ]);
        $profile->user_id = $doctor->id;
        $profile->save();

        $profile->specialties()->sync($this->resolveSpecialtyIds($request, $validated));

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor updated successfully.');
    }

    public function deleteDoctor(User $doctor)
    {
        if ($doctor->role !== 'doctor') {
            abort(404);
        }

        if ($doctor->profile_picture && Storage::disk($this->avatarDisk())->exists($doctor->profile_picture)) {
            Storage::disk($this->avatarDisk())->delete($doctor->profile_picture);
        }

        $doctor->delete();

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor deleted successfully.');
    }

    public function storeAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone'],
            'password' => 'required|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        $adminData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ];

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $adminData['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        User::create($adminData);

        return redirect()->route('superadmin.admins')->with('success', 'Admin created successfully.');
    }

    public function updateAdmin(Request $request, User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $admin->id,
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $admin->id],
            'password' => 'nullable|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        $adminData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (!empty($validated['password'])) {
            $adminData['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('profile_picture')) {
            if ($admin->profile_picture && Storage::disk($this->avatarDisk())->exists($admin->profile_picture)) {
                Storage::disk($this->avatarDisk())->delete($admin->profile_picture);
            }
            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $adminData['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        $admin->update($adminData);

        return redirect()->route('superadmin.admins')->with('success', 'Admin updated successfully.');
    }

    public function deleteAdmin(User $admin)
    {
        if ($admin->role !== 'admin') {
            abort(404);
        }

        if ((int) auth()->id() === (int) $admin->id) {
            return redirect()->route('superadmin.admins')->withErrors('You cannot delete your own admin account.');
        }

        if ($admin->profile_picture && Storage::disk($this->avatarDisk())->exists($admin->profile_picture)) {
            Storage::disk($this->avatarDisk())->delete($admin->profile_picture);
        }

        $admin->delete();

        return redirect()->route('superadmin.admins')->with('success', 'Admin deleted successfully.');
    }

    public function updateTimeOffStatus(Request $request, DoctorTimeOff $timeOff)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $status = $validated['status'];
        $timeOff->status = $status;
        $timeOff->approved_by = $status === 'approved' ? auth()->id() : null;
        $timeOff->save();

        $mailWarnings = [];
        $timeOff->loadMissing(['doctorProfile.user']);
        $doctorUser = $timeOff->doctorProfile?->user;
        if (!$doctorUser || empty($doctorUser->email)) {
            $mailWarnings[] = 'Status updated, but doctor email is missing.';
        } else {
            $mailData = [
                'doctor_name' => trim(($doctorUser->name ?? '') . ' ' . ($doctorUser->surname ?? '')),
                'type' => str_replace('_', ' ', ucfirst($timeOff->type)),
                'start_at' => $timeOff->start_at->format('d M Y H:i'),
                'end_at' => $timeOff->end_at->format('d M Y H:i'),
                'status' => $timeOff->status,
                'reason' => $timeOff->reason,
                'approved_by' => trim((auth()->user()->name ?? '') . ' ' . (auth()->user()->surname ?? '')),
            ];

            try {
                Mail::to($doctorUser->email)->send(new DoctorTimeOffStatusMail($mailData));
            } catch (\Throwable $e) {
                $mailWarnings[] = 'Status updated, but doctor notification email could not be sent.';
            }
        }

        $filters = [
            'doctor_id' => $request->input('doctor_id'),
            'date' => $request->input('date'),
            'status' => $request->input('status_filter'),
        ];

        $response = redirect()->route('superadmin.timeoff', array_filter($filters, fn ($value) => $value !== null && $value !== ''))
            ->with('success', 'Time-off request status updated.');
        if (!empty($mailWarnings)) {
            $response->with('warning', implode(' ', $mailWarnings));
        }
        return $response;
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'clinic_name' => 'required|string|max:255',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
        ]);

        foreach (['clinic_name', 'contact_email', 'contact_phone'] as $key) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $validated[$key]]
            );
        }

        return redirect()->route('superadmin.settings')->with('success', 'Site settings updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        $superAdmin = auth()->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $superAdmin->id,
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $superAdmin->id],
            'password' => 'nullable|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ]);

        $data = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('profile_picture')) {
            if ($superAdmin->profile_picture && Storage::disk($this->avatarDisk())->exists($superAdmin->profile_picture)) {
                Storage::disk($this->avatarDisk())->delete($superAdmin->profile_picture);
            }
            $file = $request->file('profile_picture');
            $filename = uniqid() . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $file->getClientOriginalName());
            $data['profile_picture'] = $file->storeAs('avatars', $filename, $this->avatarDisk());
        }

        $superAdmin->update($data);

        return redirect()->route('superadmin.profile')->with('success', 'Profile updated successfully.');
    }

    private function buildWorkingDaysArray(Request $request, array $selectedDays): array
    {
        $dayStarts = $request->input('day_start', []);
        $dayEnds = $request->input('day_end', []);
        $workingDays = [];

        foreach ($selectedDays as $day) {
            $start = trim((string) ($dayStarts[$day] ?? ''));
            $end = trim((string) ($dayEnds[$day] ?? ''));

            if ($start === '' || $end === '') {
                throw ValidationException::withMessages([
                    'working_days' => "Please set start and end time for {$day}.",
                ]);
            }
            if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
                throw ValidationException::withMessages([
                    'working_days' => "Invalid time format for {$day}.",
                ]);
            }
            if ($start >= $end) {
                throw ValidationException::withMessages([
                    'working_days' => "End time must be later than start time for {$day}.",
                ]);
            }

            $workingDays[$day] = "{$start}-{$end}";
        }

        return $workingDays;
    }

    private function resolveSpecialtyIds(Request $request, array $validated): array
    {
        $specialtyIds = $validated['specialties'] ?? [];
        $newSpecialtyName = trim((string) ($validated['new_specialty_name'] ?? ''));
        $useNewSpecialty = $request->boolean('use_new_specialty') || $newSpecialtyName !== '';

        if ($useNewSpecialty) {
            if ($newSpecialtyName === '') {
                throw ValidationException::withMessages([
                    'new_specialty_name' => 'Please enter a new specialty name or uncheck + new specialty.',
                ]);
            }

            $slugBase = Str::slug($newSpecialtyName);
            if ($slugBase === '') {
                throw ValidationException::withMessages([
                    'new_specialty_name' => 'Invalid specialty name.',
                ]);
            }

            $existingByName = Specialty::whereRaw('LOWER(name) = ?', [mb_strtolower($newSpecialtyName)])->first();
            if ($existingByName) {
                $specialtyIds[] = $existingByName->id;
            } else {
                $slug = $slugBase;
                $suffix = 2;
                while (Specialty::where('slug', $slug)->exists()) {
                    $slug = $slugBase . '-' . $suffix;
                    $suffix++;
                }

                $newSpecialty = Specialty::create([
                    'name' => $newSpecialtyName,
                    'slug' => $slug,
                ]);
                $specialtyIds[] = $newSpecialty->id;
            }
        }

        return array_values(array_unique(array_map('intval', $specialtyIds)));
    }
}
