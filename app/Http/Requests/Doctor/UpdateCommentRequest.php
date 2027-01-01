<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('comment', $this->route('appointment'));
    }

    public function rules(): array
    {
        return [
            'doctor_comments' => 'nullable|string|max:4000',
        ];
    }
}
