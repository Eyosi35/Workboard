<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{  
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'assigned_to' => ['sometimes','uuid','exists:users,id',],
            'due_date' => ['sometimes','date','after_or_equal:today',],
        ];
    }
}
