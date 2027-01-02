<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuperAdmin\StoreAdminRequest;
use App\Http\Requests\SuperAdmin\StoreDoctorRequest;
use App\Http\Requests\SuperAdmin\UpdateAdminRequest;
use App\Http\Requests\SuperAdmin\UpdateDoctorRequest;
use App\Http\Requests\SuperAdmin\UpdateProfileRequest;
use App\Http\Requests\SuperAdmin\UpdateSettingsRequest;
use App\Http\Requests\SuperAdmin\UpdateTimeOffStatusRequest;
use App\Models\DoctorProfile;
use App\Models\DoctorTimeOff;
use App\Models\Setting;
use App\Models\Specialty;
use App\Models\User;
use App\Mail\DoctorTimeOffStatusMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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

    public function storeDoctor(StoreDoctorRequest $request)
    {
        $validated = $request->validated();

        // These two can still reject the form, so they run before anything is saved.
        $workingDays = $this->buildWorkingDaysArray($request, $validated['working_days']);
        $newSpecialtyName = $this->newSpecialtyName($request, $validated);

        $userData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'doctor',
        ];

        if ($request->hasFile('profile_picture')) {
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }
            $userData['profile_picture'] = $upload['path'];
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

        $profile->specialties()->sync($this->resolveSpecialtyIds($validated['specialties'] ?? [], $newSpecialtyName));

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor created successfully.');
    }

    public function updateDoctor(UpdateDoctorRequest $request, User $doctor)
    {
        $validated = $request->validated();

        // These two can still reject the form, so they run before anything is saved.
        $workingDays = $this->buildWorkingDaysArray($request, $validated['working_days']);
        $newSpecialtyName = $this->newSpecialtyName($request, $validated);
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
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }
            $this->deleteAvatarIfExists($doctor->profile_picture);
            $doctorData['profile_picture'] = $upload['path'];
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

        $profile->specialties()->sync($this->resolveSpecialtyIds($validated['specialties'] ?? [], $newSpecialtyName));

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor updated successfully.');
    }

    public function deleteDoctor(User $doctor)
    {
        Gate::authorize('manageDoctor', $doctor);

        // The picture goes last, so a failed delete doesn't lose it.
        $doctor->delete();
        $this->deleteAvatarIfExists($doctor->profile_picture);

        return redirect()->route('superadmin.doctors')->with('success', 'Doctor deleted successfully.');
    }

    public function storeAdmin(StoreAdminRequest $request)
    {
        $validated = $request->validated();

        $adminData = [
            'name' => $validated['name'],
            'surname' => $validated['surname'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
        ];

        if ($request->hasFile('profile_picture')) {
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }
            $adminData['profile_picture'] = $upload['path'];
        }

        User::create($adminData);

        return redirect()->route('superadmin.admins')->with('success', 'Admin created successfully.');
    }

    public function updateAdmin(UpdateAdminRequest $request, User $admin)
    {
        $validated = $request->validated();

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
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }
            $this->deleteAvatarIfExists($admin->profile_picture);
            $adminData['profile_picture'] = $upload['path'];
        }

        $admin->update($adminData);

        return redirect()->route('superadmin.admins')->with('success', 'Admin updated successfully.');
    }

    public function deleteAdmin(User $admin)
    {
        Gate::authorize('manageAdmin', $admin);

        if ((int) auth()->id() === (int) $admin->id) {
            return redirect()->route('superadmin.admins')->withErrors('You cannot delete your own admin account.');
        }

        // The picture goes last, so a failed delete doesn't lose it.
        $admin->delete();
        $this->deleteAvatarIfExists($admin->profile_picture);

        return redirect()->route('superadmin.admins')->with('success', 'Admin deleted successfully.');
    }

    public function updateTimeOffStatus(UpdateTimeOffStatusRequest $request, DoctorTimeOff $timeOff)
    {
        $validated = $request->validated();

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

    public function updateSettings(UpdateSettingsRequest $request)
    {
        $validated = $request->validated();

        foreach (['clinic_name', 'contact_email', 'contact_phone'] as $key) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $validated[$key]]
            );
        }

        return redirect()->route('superadmin.settings')->with('success', 'Site settings updated successfully.');
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $superAdmin = auth()->user();

        $validated = $request->validated();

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
            $upload = $this->storeAvatar($request->file('profile_picture'));
            if (!$upload['path']) {
                return back()->withErrors(['profile_picture' => $upload['error']])->withInput();
            }
            $this->deleteAvatarIfExists($superAdmin->profile_picture);
            $data['profile_picture'] = $upload['path'];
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

    /** The checked "+ New Specialty" name, or null when the form doesn't ask for a new one. */
    private function newSpecialtyName(Request $request, array $validated): ?string
    {
        $name = trim((string) ($validated['new_specialty_name'] ?? ''));

        if ($name === '') {
            if (!$request->boolean('use_new_specialty')) {
                return null;
            }

            throw ValidationException::withMessages([
                'new_specialty_name' => 'Please enter a new specialty name or uncheck + new specialty.',
            ]);
        }

        if (Str::slug($name) === '') {
            throw ValidationException::withMessages([
                'new_specialty_name' => 'Invalid specialty name.',
            ]);
        }

        return $name;
    }

    /** Creates the new specialty if there isn't one with that name yet. */
    private function resolveSpecialtyIds(array $specialtyIds, ?string $newSpecialtyName): array
    {
        if ($newSpecialtyName !== null) {
            // Compared in PHP because LOWER() in SQLite only lowercases English letters.
            $lowerName = mb_strtolower($newSpecialtyName);
            $existingByName = Specialty::orderBy('id')->get()
                ->first(fn (Specialty $specialty) => mb_strtolower($specialty->name) === $lowerName);
            if ($existingByName) {
                $specialtyIds[] = $existingByName->id;
            } else {
                $slugBase = Str::slug($newSpecialtyName);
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
