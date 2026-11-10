<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $submission->assignment->title }} - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        @php
            $isTeacher = auth()->user()->isTeacher();
            $isOwner    = $isTeacher && $submission->assignment->teacher_id === auth()->id();
        @endphp

        <x-dashboard-sidebar active="{{ $isTeacher ? 'grades' : 'assignments' }}" role="{{ $isTeacher ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                {{-- Back links --}}
                @if ($isOwner)
                    <a href="{{ route('submissions.download', $submission) }}" class="text-sm text-zinc-400 hover:text-white mr-4 inline-flex items-center gap-1">
                        &larr; Download
                    </a>
                    <a href="{{ route('assignments.show', $submission->assignment) }}" class="text-sm text-zinc-400 hover:text-white">
                        &larr; Back to {{ $submission->assignment->title }}
                    </a>
                @else
                    <a href="{{ route('assignments.show', $submission->assignment) }}" class="text-sm text-zinc-400 hover:text-white">
                        &larr; Back to {{ $submission->assignment->title }}
                    </a>
                @endif

                <article class="mt-4 overflow-hidden rounded-xl bg-[#1a1a1a]">
                    <div class="h-32 bg-gradient-to-r from-[#1e3a5f] to-[#3d1e3f]" aria-hidden="true"></div>

                    <div class="p-6 sm:p-8">
                        <span class="inline-block rounded-full bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-zinc-300">
                            {{ $submission->assignment->title }}
                        </span>

                        <h1 class="mt-3 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            Submission by {{ $submission->student->name }}
                        </h1>

                        <p class="mt-2 text-sm text-zinc-400">
                            Submitted
                            <time datetime="{{ $submission->submitted_at->toIso8601String() }}">
                                {{ $submission->submitted_at->format('F j, Y \a\t g:i A') }}
                            </time>
                        </p>

                        @if ($submission->content)
                            <div class="mt-6 whitespace-pre-line text-[15px] leading-relaxed text-zinc-300">
                                {{ $submission->content }}
                            </div>
                        @endif

                        @if ($submission->file_path)
                            <div class="mt-6">
                                <a href="{{ route('submissions.download', $submission) }}"
                                   class="inline-flex items-center gap-2 rounded-lg bg-blue-500 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    Download file
                                </a>
                            </div>
                        @endif

                        @if (!$submission->content && !$submission->file_path)
                            <div class="mt-6 text-zinc-400">
                                <p>No content or file submitted.</p>
                            </div>
                        @endif

                        {{-- Grade display — for students viewing their own submission --}}
                        @if (!$isOwner && $submission->grade)
                            @php
                                $grade = $submission->grade;
                                $maxScore = $submission->assignment->max_score ?? 100;
                                $score = (int) $grade->score;
                                $pct = $maxScore > 0 ? round(($score / $maxScore) * 100, 1) : 0;
                            @endphp
                            <div class="mt-8 border-t border-white/5 pt-5">
                                <h3 class="font-semibold text-white">Your grade</h3>
                                <div class="mt-4 space-y-3 rounded-lg bg-[#0d0d0d] p-5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-zinc-400">Score</span>
                                        <span class="font-semibold text-white text-lg">{{ $score }}/{{ $maxScore }} ({{ $pct }}%)</span>
                                    </div>
                                    @if ($grade->feedback)
                                        <div class="border-t border-white/5 pt-3">
                                            <span class="text-sm text-zinc-400">Feedback</span>
                                            <p class="mt-1 whitespace-pre-line text-zinc-300">{{ $grade->feedback }}</p>
                                        </div>
                                    @endif
                                    <div class="border-t border-white/5 pt-3 text-xs text-zinc-500">
                                        Graded by {{ $grade->teacher->name ?? 'Unknown teacher' }} on
                                        <time datetime="{{ $grade->graded_at->toIso8601String() }}">
                                            {{ $grade->graded_at->format('F j, Y \a\t g:i A') }}
                                        </time>
                                    </div>
                                </div>

                                <div class="mt-5 rounded-lg bg-yellow-500/10 border border-yellow-500/30 px-4 py-3">
                                    <p class="text-sm text-yellow-400">
                                        <strong>Note:</strong> Grades shown here are for class activities and are not official report card grades.
                                    </p>
                                </div>
                            </div>
                        @endif

                        {{-- Grading section — teachers only, for submissions on their own assignments --}}
                        @if ($isOwner)
                            @php
                                $existingGrade = \App\Models\Grade::where('submission_id', $submission->id)
                                    ->where('teacher_id', auth()->id())
                                    ->first();
                                $maxScore = $submission->assignment->max_score ?? 100;
                            @endphp

                            <div class="mt-8 border-t border-white/5 pt-5">
                                <h3 class="font-semibold text-white">
                                    Enter grade{{ $existingGrade ? ' (Update)' : '' }}
                                </h3>

                                <form method="POST" action="{{ route('grades.store') }}" class="mt-4 space-y-4 rounded-lg bg-[#0d0d0d] p-5">
                                    @csrf

                                    <input type="hidden" name="submission_id" value="{{ $submission->id }}">

                                    <div>
                                        <label for="score" class="mb-1.5 block text-sm font-medium text-zinc-400">
                                            Score <span class="text-red-400">*</span> (out of {{ $maxScore }})
                                        </label>
                                        <input
                                            type="number"
                                            id="score"
                                            name="score"
                                            min="0"
                                            max="{{ $maxScore }}"
                                            placeholder="0"
                                            step="any"
                                            class="w-full rounded-lg border border-zinc-700 bg-[#0a0a0a] px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                            required
                                        >
                                        <p class="mt-1 text-xs text-zinc-500">Enter a numeric score between 0 and {{ $maxScore }}.</p>
                                        <x-input-error :messages="$errors->get('score')" class="mt-2" />
                                    </div>

                                    <div>
                                        <label for="feedback" class="mb-1.5 block text-sm font-medium text-zinc-400">
                                            Feedback (optional)
                                        </label>
                                        <textarea
                                            id="feedback"
                                            name="feedback"
                                            rows="4"
                                            placeholder="Comments, suggestions, or notes..."
                                            class="w-full rounded-lg border border-zinc-700 bg-[#0a0a0a] px-4 py-2.5 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                        >{{ old('feedback') }}</textarea>
                                        <p class="mt-1 text-xs text-zinc-500">Maximum 2000 characters.</p>
                                        <x-input-error :messages="$errors->get('feedback')" class="mt-2" />
                                    </div>

                                    <div class="flex justify-end pt-2 border-t border-white/5">
                                        <button
                                            type="submit"
                                            class="rounded-lg bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                        >
                                            {{ $existingGrade ? 'Update grade' : 'Submit grade' }}
                                        </button>
                                    </div>
                                </form>

                                <div class="mt-5 rounded-lg bg-yellow-500/10 border border-yellow-500/30 px-4 py-3">
                                    <p class="text-sm text-yellow-400">
                                        <strong>Note:</strong> Grades shown here are for class activities and are not official report card grades.
                                    </p>
                                </div>
                            </div>
                        @endif
                    </div>
                </article>
            </div>
        </div>
    </body>
</html>
