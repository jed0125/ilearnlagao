<?php

namespace App\Http\Controllers;

use App\Http\Requests\LessonStoreRequest;
use App\Http\Requests\LessonUpdateRequest;
use App\Models\Lesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LessonController extends Controller
{
    /**
     * Display a listing of the lessons.
     * Teachers see only their own; students see all lessons.
     */
    public function index(): View
    {
        $user = Auth::user();

        if ($user->isTeacher()) {
            $lessons = $user->lessons()->with('teacher')->latest()->paginate(10);
        } else {
            $lessons = Lesson::with('teacher')->latest()->paginate(10);
        }

        return view('lessons.index', compact('lessons'));
    }

    /**
     * Show the form for creating a new lesson.
     * Teacher-only (guarded by the `teacher` middleware on the route).
     */
    public function create(): View
    {
        $this->authorize('create', Lesson::class);

        return view('lessons.create');
    }

    /**
     * Store a newly created lesson.
     * Teacher-only.
     */
    public function store(LessonStoreRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $lesson = $user->lessons()->create([
            'title' => $request->title,
            'subject' => $request->subject,
            'content' => $request->content,
        ]);

        return redirect()->route('lessons.index')
            ->with('status', "Lesson '{$lesson->title}' posted successfully.");
    }

    /**
     * Display the specified lesson.
     */
    public function show(Lesson $lesson): View
    {
        return view('lessons.show', compact('lesson'));
    }

    /**
     * Show the form for editing the specified lesson.
     * Teacher-only, only their own lesson.
     */
    public function edit(Lesson $lesson): View
    {
        $this->authorize('update', $lesson);

        return view('lessons.edit', compact('lesson'));
    }

    /**
     * Update the specified lesson.
     * Teacher-only, only their own lesson.
     */
    public function update(LessonUpdateRequest $request, Lesson $lesson): RedirectResponse
    {
        $this->authorize('update', $lesson);

        $lesson->update([
            'title' => $request->title,
            'subject' => $request->subject,
            'content' => $request->content,
        ]);

        return redirect()->route('lessons.index')
            ->with('status', "Lesson '{$lesson->title}' updated successfully.");
    }

    /**
     * Remove the specified lesson.
     * Teacher-only, only their own lesson.
     */
    public function destroy(Lesson $lesson): RedirectResponse
    {
        $this->authorize('delete', $lesson);

        $lesson->delete();

        return redirect()->route('lessons.index')
            ->with('status', "Lesson '{$lesson->title}' deleted successfully.");
    }
}
