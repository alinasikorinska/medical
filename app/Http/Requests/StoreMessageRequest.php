<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => 'required|string|max:4000',
            'ticket_id' => 'nullable|integer|exists:tickets,id',
        ];
    }
}
