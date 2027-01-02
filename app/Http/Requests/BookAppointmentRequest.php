<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookAppointmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'patient_name' => 'required|string|max:255',
            'patient_email' => 'required|email|max:255',
            'patient_phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
            'notes' => 'nullable|string|max:2000',
            'appointment_date' => 'bail|required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
        ];
    }

    public function messages(): array
    {
        return [
            'appointment_date.after_or_equal' => 'You cannot choose a past date.',
        ];
    }
}
