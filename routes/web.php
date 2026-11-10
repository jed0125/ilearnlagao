<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionController;
use App\Models\Assignment;
use App\Models\Lesson;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $role = auth()->user()->role ?? 'student';

    if ($role === 'teacher') {
        return redirect()->route('teacher.dashboard');
    }

    return redirect()->route('student.dashboard');
})->middleware(['auth'])->name('dashboard');

// Teacher Dashboard — left sidebar + posted lessons + grading/messages widgets
Route::get('/teacher/dashboard', function () {
    // Only this teacher's own lessons, newest first
    $lessons = auth()->user()->lessons()->latest()->take(4)->get();
    $assignments = auth()->user()->assignments()->withCount('submissions')->latest()->take(4)->get();

    return view('teacher-dashboard', compact('lessons', 'assignments'));
})->middleware(['auth', 'teacher'])->name('teacher.dashboard');

// Student Dashboard
Route::get('/student/dashboard', function () {
    // Every lesson in the school for now — later scoped to the student's section
    $lessons = Lesson::with('teacher')->latest()->take(4)->get();
    $assignments = Assignment::with('teacher')
        ->where('due_at', '>=', now())
        ->whereDoesntHave('submissions', function ($query) {
            $query->where('student_id', auth()->id());
        })
        ->latest()
        ->take(4)
        ->get();

    return view('student-dashboard', compact('lessons', 'assignments'));
})->middleware(['auth', 'student'])->name('student.dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Teacher-only write operations. The `teacher` middleware blocks students at the
// door; LessonPolicy then narrows edit/update/delete to the owning teacher.
//
// NOTE: `lessons/create` is registered before `lessons/{lesson}` on purpose —
// otherwise the literal string "create" is captured as a lesson id and 404s.
Route::middleware(['auth', 'teacher'])->group(function () {
    Route::get('/lessons/create', [LessonController::class, 'create'])->name('lessons.create');
    Route::post('/lessons', [LessonController::class, 'store'])->name('lessons.store');
    Route::get('/lessons/{lesson}/edit', [LessonController::class, 'edit'])->name('lessons.edit');
    Route::put('/lessons/{lesson}', [LessonController::class, 'update'])->name('lessons.update');
    Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->name('lessons.destroy');
});

// Lessons — any signed-in user can browse; only the owner can write
Route::middleware('auth')->group(function () {
    Route::get('/lessons', [LessonController::class, 'index'])->name('lessons.index');
    Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
});

// Assignments — teacher write, anyone read
Route::middleware(['auth', 'teacher'])->group(function () {
    Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
    Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
    Route::get('/assignments/{assignment}/edit', [AssignmentController::class, 'edit'])->name('assignments.edit');
    Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
});

// Submissions — student submit, student/teacher view own
Route::middleware('auth')->group(function () {
    Route::post('/assignments/{assignment}/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::get('/submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('/submissions/{submission}/download', [SubmissionController::class, 'download'])->name('submissions.download');
});

// Grades — teacher grade a submission; any user can view their own grades
Route::middleware(['auth', 'teacher'])->group(function () {
    Route::get('/grades/create/{submission}', [GradeController::class, 'create'])->name('grades.create');
    Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
});

require __DIR__.'/auth.php';
