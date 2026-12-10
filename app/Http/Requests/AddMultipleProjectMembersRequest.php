<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddMultipleProjectMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'users' => ['required', 'array', 'min:1'],
            'users.*' => ['required', 'uuid', 'distinct', 'exists:users,id'],
        ];
    }
}