<?php

namespace App\Http\Requests\Admin;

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
        ];
    }
}
