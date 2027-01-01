<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateReviewStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('moderate', $this->route('review'));
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:visible,hidden',
            'moderation_reason' => 'nullable|string|max:500',
        ];
    }
}
