<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmissionStoreRequest;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function store(SubmissionStoreRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->authorize('create', Submission::class);

        $user = Auth::user();

        if (now()->greaterThan($assignment->due_at)) {
            return back()->withErrors(['due_at' => 'The due date has passed. Late submissions are not allowed.']);
        }

        $existing = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existing) {
            return back()->withErrors(['submission' => 'You have already submitted this assignment.']);
        }

        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('submissions', 'local');
        }

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
            'content' => $request->content,
            'file_path' => $filePath,
            'submitted_at' => now(),
        ]);

        return redirect()->route('assignments.show', $assignment)
            ->with('status', 'Assignment submitted successfully.');
    }

    public function show(Submission $submission): View
    {
        $this->authorize('view', $submission);

        return view('submissions.show', compact('submission'));
    }

    public function download(Submission $submission)
    {
        $this->authorize('view', $submission);

        if (!$submission->file_path || !Storage::disk('local')->exists($submission->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($submission->file_path);
    }
}