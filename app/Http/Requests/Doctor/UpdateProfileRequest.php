<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $this->user()->id],
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
            'bio' => 'nullable|string|max:4000',
            'experience_years' => 'required|integer|min:0|max:80',
            'price_per_visit' => 'required|numeric|min:0|max:999999.99',
            'slot_duration_minutes' => 'required|integer|min:5|max:240',
            'working_days' => 'array',
            'working_days.*' => 'in:Sunday,Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'day_start' => 'array',
            'day_end' => 'array',
        ];
    }
}
