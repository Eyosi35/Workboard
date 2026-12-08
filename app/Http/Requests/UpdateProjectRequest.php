<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    
    public function rules(): array
    {
        return [
            "name" => ['sometimes', 'string', 'max:100'],
            "description" => ['sometimes', 'string', 'nullable'],
            "status" => ['sometimes', 'string', 'in:not_started,in_progress,completed,on_hold']
        ];
    }
}
