<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $assignment->title }} - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        @php
            $isTeacher = auth()->user()->isTeacher();
            $isOwner = $isTeacher && $assignment->teacher_id === auth()->id();
            $isStudent = auth()->user()->isStudent();
        @endphp

        <x-dashboard-sidebar active="assignments" role="{{ $isTeacher ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <a href="{{ route('assignments.index') }}" class="text-sm text-zinc-400 hover:text-white">
                    &larr; Back to assignments
                </a>

                <article class="mt-4 overflow-hidden rounded-xl bg-[#1a1a1a]">
                    <div class="h-32 bg-gradient-to-r from-[#1e3a5f] to-[#3d1e3f]" aria-hidden="true"></div>

                    <div class="p-6 sm:p-8">
                        <span class="inline-block rounded-full bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-zinc-300">
                            Due {{ $assignment->due_at->format('F j, Y \a\t g:i A') }}
                        </span>

                        <h1 class="mt-3 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            {{ $assignment->title }}
                        </h1>

                        <p class="mt-2 text-sm text-zinc-400">
                            Created by
                            <span class="text-zinc-300">{{ $assignment->teacher?->name ?? 'Unknown teacher' }}</span>
                            on
                            <time datetime="{{ $assignment->created_at->toIso8601String() }}">
                                {{ $assignment->created_at->format('F j, Y') }}
                            </time>

                            @if ($assignment->updated_at?->isAfter($assignment->created_at))
                                &middot; updated {{ $assignment->updated_at->diffForHumans() }}
                            @endif
                        </p>

                        @if ($isOwner)
                            <div class="mt-5 flex items-center gap-3 border-b border-white/5 pb-5 text-sm font-medium">
                                <a href="{{ route('assignments.edit', $assignment) }}"
                                   class="rounded-lg border border-zinc-700 px-4 py-2 text-zinc-200 transition-colors hover:border-blue-500 hover:text-white">
                                    Edit assignment
                                </a>

                                <form method="POST" action="{{ route('assignments.destroy', $assignment) }}"
                                      onsubmit="return confirm('Delete this assignment? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-500/40 px-4 py-2 text-red-400 transition-colors hover:border-red-500 hover:text-red-300">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="mt-6 whitespace-pre-line text-[15px] leading-relaxed text-zinc-300">
                            {{ $assignment->instructions }}
                        </div>

                        @if ($isStudent)
                            @php
                                $submission = $assignment->submissions()->where('student_id', auth()->id())->first();
                                $isLate = now()->greaterThan($assignment->due_at);
                            @endphp

                            @if ($submission)
                                <div class="mt-8 rounded-xl bg-[#111] border border-zinc-800 p-5">
                                    <h3 class="font-semibold text-white">Your submission</h3>
                                    <p class="mt-2 text-sm text-zinc-400">
                                        Submitted {{ $submission->submitted_at->diffForHumans() }}
                                    </p>

                                    @if ($submission->content)
                                        <div class="mt-3 whitespace-pre-line text-zinc-300">
                                            {{ $submission->content }}
                                        </div>
                                    @endif

                                    @if ($submission->file_path)
                                        <div class="mt-3">
                                            <a href="{{ route('submissions.download', $submission) }}"
                                               class="inline-flex items-center gap-2 rounded-lg border border-zinc-700 px-4 py-2 text-sm text-blue-400 transition-colors hover:border-blue-500 hover:text-blue-300">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                </svg>
                                                Download file
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @elseif (!$isLate)
                                <form method="POST" action="{{ route('submissions.store', $assignment) }}" enctype="multipart/form-data" class="mt-8 rounded-xl bg-[#111] border border-zinc-800 p-5 space-y-4">
                                    @csrf

                                    <h3 class="font-semibold text-white">Submit assignment</h3>

                                    <div>
                                        <label for="content" class="mb-1.5 block text-sm text-zinc-400">Text submission (optional if uploading a file)</label>
                                        <textarea
                                            id="content"
                                            name="content"
                                            rows="6"
                                            placeholder="Write your response here..."
                                            class="w-full rounded-lg border border-zinc-700 bg-[#0a0a0a] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                                        >{{ old('content') }}</textarea>
                                        <x-input-error :messages="$errors->get('content')" class="mt-2" />
                                    </div>

                                    <div>
                                        <label for="file" class="mb-1.5 block text-sm text-zinc-400">File upload (optional)</label>
                                        <input
                                            type="file"
                                            id="file"
                                            name="file"
                                            accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                                            class="w-full text-sm text-zinc-400 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-500 file:px-4 file:py-2 file:text-white file:font-medium hover:file:bg-blue-600"
                                        >
                                        <p class="mt-1 text-xs text-zinc-500">PDF, DOC, DOCX, PNG, JPG (max 5 MB)</p>
                                        <x-input-error :messages="$errors->get('file')" class="mt-2" />
                                    </div>

                                    <x-input-error :messages="$errors->get('submission')" class="mt-2" />

                                    <button
                                        type="submit"
                                        class="rounded-lg bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                    >
                                        Submit assignment
                                    </button>
                                </form>
                            @else
                                <div class="mt-8 rounded-xl bg-red-500/10 border border-red-500/30 p-5 text-center">
                                    <p class="text-red-400">The due date has passed. Late submissions are not allowed.</p>
                                </div>
                            @endif
                        @endif

                        @if ($isOwner && $submissions->isNotEmpty())
                            <div class="mt-8">
                                <h3 class="font-semibold text-white">Submissions ({{ $submissions->count() }})</h3>

                                <div class="mt-4 space-y-3">
                                    @foreach ($submissions as $submission)
                                        @php
                                            $grade = $submission->grade;
                                            $maxScore = $submission->assignment->max_score ?? 100;
                                        @endphp
                                        <div class="flex items-center justify-between gap-4 rounded-lg bg-[#111] border border-zinc-800 p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-full bg-zinc-800 flex items-center justify-center">
                                                    <span class="text-sm font-medium text-zinc-300">{{ strtoupper($submission->student->name[0]) }}</span>
                                                </div>
                                                <div>
                                                    <p class="font-medium text-white">{{ $submission->student->name }}</p>
                                                    <p class="text-sm text-zinc-400">Submitted {{ $submission->submitted_at->diffForHumans() }}</p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                @php
                                                    $hasText = !empty($submission->content);
                                                    $hasFile = !empty($submission->file_path);
                                                    $typeLabel = $hasText && $hasFile ? 'Text + file' : ($hasText ? 'Text answer' : ($hasFile ? 'File' : 'Empty'));
                                                @endphp
                                                <span class="text-xs text-zinc-500">{{ $typeLabel }}</span>
                                                
                                                @if ($grade)
                                                    <span class="text-sm font-medium text-emerald-400">Graded {{ (int)$grade->score }}/{{ $maxScore }}</span>
                                                @else
                                                    <span class="text-sm font-medium text-zinc-500">Not graded</span>
                                                @endif
                                                
                                                @if ($hasFile)
                                                    <a href="{{ route('submissions.download', $submission) }}"
                                                       class="rounded-lg border border-zinc-700 px-3 py-1.5 text-sm text-blue-400 transition-colors hover:border-blue-500 hover:text-blue-300">
                                                        Download file
                                                    </a>
                                                @endif
                                                <a href="{{ route('submissions.show', $submission) }}"
                                                   class="rounded-lg border border-zinc-700 px-3 py-1.5 text-sm text-zinc-300 transition-colors hover:border-zinc-600 hover:text-white">
                                                    View
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </article>
            </div>
        </div>
    </body>
</html>