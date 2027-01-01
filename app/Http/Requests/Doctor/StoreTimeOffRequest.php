<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreTimeOffRequest extends FormRequest
{
    /** Time off belongs to a doctor profile, so a missing profile is reported before the form is checked. */
    protected function prepareForValidation(): void
    {
        if (!$this->user()->doctorProfile) {
            throw ValidationException::withMessages(['time_off' => 'Doctor profile is missing.']);
        }
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:day_off,sick_leave,vacation',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'reason' => 'nullable|string|max:2000',
        ];
    }
}
