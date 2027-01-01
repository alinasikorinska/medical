<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateAdminRequest extends FormRequest
{
    /** Checked before the rules, so a user who isn't an admin is a 404. */
    public function authorize(): Response
    {
        return Gate::inspect('manageAdmin', $this->route('admin'));
    }

    public function rules(): array
    {
        $admin = $this->route('admin');

        return [
            'name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $admin->id,
            'phone' => ['required', 'string', 'min:7', 'max:25', 'regex:/^[0-9+\-\s()]+$/', 'unique:users,phone,' . $admin->id],
            'password' => 'nullable|string|min:8|confirmed',
            'profile_picture' => 'nullable|file|mimes:jpg,jpeg,png,webp,avif|max:4096',
        ];
    }
}
