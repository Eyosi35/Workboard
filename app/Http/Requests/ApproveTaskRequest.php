<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ApproveTaskRequest extends FormRequest
{    
    public function authorize(): bool{
        return true;
    }
   
    public function rules(): array
    {
        return [
            'feedback' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
