<?php

namespace App\Http\Controllers;

use App\Http\Requests\GradeStoreRequest;
use App\Models\Assignment;
use App\Models\Grade;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GradeController extends Controller
{
    /**
     * Display a listing of grades.
     * Students see their own grades; teachers see grades they've entered.
     */
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isStudent()) {
            $grades = Grade::whereHas('submission', function ($query) use ($user) {
                    $query->where('student_id', $user->id);
                })
                ->with(['submission.assignment', 'teacher'])
                ->latest('graded_at')
                ->paginate(15);
        } else {
            $grades = Grade::where('teacher_id', $user->id)
                ->with(['submission.student', 'submission.assignment'])
                ->latest('graded_at')
                ->paginate(15);
        }

        return view('grades.index', compact('grades'));
    }

    /**
     * Display the grade form for a submission on the teacher's submission page.
     */
    public function create(Submission $submission): View
    {
        $this->authorize('create', Grade::class);

        $assignment = $submission->assignment;

        // Find an existing grade for this submission so the form can say "Update grade"
        $grade = Grade::where('submission_id', $submission->id)
            ->where('teacher_id', Auth::id())
            ->first();

        return view('grades.create', [
            'submission' => $submission,
            'assignment' => $assignment,
            'grade'      => $grade,
        ]);
    }

    /**
     * Store or update a grade for a submission.
     */
    public function store(GradeStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $submission = Submission::with('assignment')->findOrFail($validated['submission_id']);

        // Ensure the authenticated teacher owns the assignment
        // We use a temporary Grade instance with the submission to check the policy
        $grade = new Grade(['submission_id' => $submission->id]);
        $grade->setRelation('submission', $submission);
        
        if (! Gate::allows('grade', $grade)) {
            abort(403);
        }

        // Use updateOrCreate so regrading overwrites rather than duplicating
        Grade::updateOrCreate(
            ['submission_id' => $submission->id],
            [
                'teacher_id'  => Auth::id(),
                'score'       => $validated['score'],
                'feedback'    => $validated['feedback'] ?? null,
                'graded_at'   => now(),
            ]
        );

        return redirect()
            ->route('submissions.show', $submission)
            ->with('status', "Grade updated successfully.");
    }
}