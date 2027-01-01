<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateDoctorRequest extends FormRequest
{
    /** Checked before the rules, so a user who isn't a doctor is a 404. */
    public function authorize(): Response
    {
        return Gate::inspect('manageDoctor', $this->route('doctor'));
    }

    public function rules(): array
    {
        $doctor = $this->route('doctor');

        return [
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
        ];
    }
}
