<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReplyToTicketRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'body' => 'required|string|max:4000',
        ];
    }
}
