<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable','uuid','exists:users,id',],
            'due_date' => ['nullable','date','after_or_equal:today',],
        ];
    }
}
