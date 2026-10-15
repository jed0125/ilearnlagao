<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Submission - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        @php
            $isTeacher = auth()->user()->isTeacher();
            $isStudent = auth()->user()->isStudent();
        @endphp

        <x-dashboard-sidebar active="assignments" role="{{ $isTeacher ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <a href="{{ route('assignments.show', $submission->assignment) }}" class="text-sm text-zinc-400 hover:text-white">
                    &larr; Back to assignment
                </a>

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
                    </div>
                </article>
            </div>
        </div>
    </body>
</html>