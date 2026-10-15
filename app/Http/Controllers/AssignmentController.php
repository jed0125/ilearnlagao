<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignmentStoreRequest;
use App\Http\Requests\AssignmentUpdateRequest;
use App\Models\Assignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isTeacher()) {
            $assignments = $user->assignments()->with('teacher')->latest()->paginate(10);
        } else {
            $assignments = Assignment::with('teacher')->latest()->paginate(10);
        }

        return view('assignments.index', compact('assignments'));
    }

    public function create(): View
    {
        $this->authorize('create', Assignment::class);

        return view('assignments.create');
    }

    public function store(AssignmentStoreRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $assignment = $user->assignments()->create([
            'title' => $request->title,
            'instructions' => $request->instructions,
            'due_at' => $request->due_at,
        ]);

        return redirect()->route('assignments.index')
            ->with('status', "Assignment '{$assignment->title}' created successfully.");
    }

    public function show(Assignment $assignment): View
    {
        $this->authorize('view', $assignment);

        $user = Auth::user();
        $submissions = collect();

        // Only load submissions if user is the owning teacher
        if ($user->isTeacher() && $assignment->teacher_id === $user->id) {
            $submissions = $assignment->submissions()->with('student')->get();
        }

        return view('assignments.show', compact('assignment', 'submissions'));
    }

    public function edit(Assignment $assignment): View
    {
        $this->authorize('update', $assignment);

        return view('assignments.edit', compact('assignment'));
    }

    public function update(AssignmentUpdateRequest $request, Assignment $assignment): RedirectResponse
    {
        $this->authorize('update', $assignment);

        $assignment->update([
            'title' => $request->title,
            'instructions' => $request->instructions,
            'due_at' => $request->due_at,
        ]);

        return redirect()->route('assignments.index')
            ->with('status', "Assignment '{$assignment->title}' updated successfully.");
    }

    public function destroy(Assignment $assignment): RedirectResponse
    {
        $this->authorize('delete', $assignment);

        $assignment->delete();

        return redirect()->route('assignments.index')
            ->with('status', "Assignment '{$assignment->title}' deleted successfully.");
    }
}