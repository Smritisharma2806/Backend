<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'organization_id' => ['sometimes', 'exists:organizations,id'],

            'name' => ['sometimes', 'required', 'string', 'max:255'],

            'email' => ['sometimes', 'nullable', 'email', 'max:255'],

            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],

            'address' => ['sometimes', 'nullable', 'string'],

            'website' => ['sometimes', 'nullable', 'url', 'max:255'],

            'status' => ['sometimes', 'boolean'],
        ];
    }
}
