<?php

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Route;

class GradeStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isTeacher();
    }

    public function rules(): array
    {
        // The score ceiling is the assignment's own max_score, so a teacher cannot
        // enter a score above what the assignment allows. Resolve lazily from the
        // submission table so the rule applies after the request body is checked.
        $submission = Submission::with('assignment')->where('id', $this->input('submission_id'))->first();
        $maxScore = $submission ? ($submission->assignment->max_score ?? 100) : 100;

        return [
            'submission_id' => 'required|exists:submissions,id',
            'score' => [
                'required',
                'numeric',
                'min:0',
                'max:' . $maxScore,
            ],
            'feedback' => 'nullable|string|max:2000',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        $submissionId = $this->input('submission_id');
        $redirectUrl = $submissionId ? route('submissions.show', $submissionId) : url()->previous();

        throw new HttpResponseException(
            redirect($redirectUrl)
                ->withErrors($validator)
                ->withInput()
        );
    }
}