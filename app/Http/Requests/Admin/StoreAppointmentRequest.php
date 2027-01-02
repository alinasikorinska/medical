<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAppointmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'doctor_id' => 'required|integer|exists:users,id',
            'appointment_date' => 'bail|required|date_format:Y-m-d|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'status' => 'required|in:created,pending,unpaid,confirmed,cancelled',
        ];
    }

    public function messages(): array
    {
        return [
            'appointment_date.after_or_equal' => 'You cannot choose a past date.',
        ];
    }
}
