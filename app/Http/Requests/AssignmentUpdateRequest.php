<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AssignmentUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isTeacher();
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'instructions' => 'required|string',
            'due_at' => 'required|date|after:now',
            'max_score' => 'nullable|integer|min:0|max:1000',
        ];
    }
}