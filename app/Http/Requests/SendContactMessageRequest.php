<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SendContactMessageRequest extends FormRequest
{
    /** The contact form shows one general warning instead of an error per field. */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(back()
            ->withInput()
            ->with('warning', 'Message could not be sent right now. Please try again in a moment.'));
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'message' => 'required|string|max:5000',
        ];
    }
}
