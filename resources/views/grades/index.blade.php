<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Grades - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        {{-- Fixed left nav (~220px); collapses to top bar + drawer on mobile --}}
        <x-dashboard-sidebar active="grades" role="{{ auth()->user()->isTeacher() ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-7xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                @if (session('status'))
                    <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-400">
                        {{ session('status') }}
                    </div>
                @endif

                <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-semibold tracking-tight text-white">
                            {{ auth()->user()->isTeacher() ? 'My grades' : 'Your grades' }}
                        </h1>
                        <p class="mt-1 text-sm text-zinc-400">
                            @if (auth()->user()->isTeacher())
                                {{ $grades->total() }} graded, {{ $ungradedSubmissions->total() }} waiting to be graded.
                            @else
                                {{ $grades->total() }}
                                {{ \Illuminate\Support\Str::plural('grade', $grades->total()) }}
                                are recorded here.
                            @endif
                        </p>
                    </div>
                </header>

                @if (auth()->user()->isTeacher())
                    {{-- TEACHER VIEW --}}
                    @if ($grades->isEmpty() && $ungradedSubmissions->isEmpty())
                        <div class="rounded-xl bg-[#1a1a1a] px-5 py-10 text-center">
                            <p class="text-zinc-400">
                                No submissions have been made for your assignments yet.
                            </p>
                        </div>
                    @else
                        {{-- GRADED SECTION --}}
                        @if (!$grades->isEmpty())
                            <section class="mb-10">
                                <h2 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Graded ({{ $grades->total() }})
                                </h2>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($grades as $grade)
                                        @php
                                            $score = (int) ($grade->score ?? 0);
                                            $max   = (int) ($grade->submission->assignment->max_score ?? 100);
                                            $pct   = $max > 0 ? round(($score / $max) * 100, 1) : 0;

                                            $letter = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));
                                        @endphp

                                        <a href="{{ route('submissions.show', $grade->submission) }}"
                                           class="block rounded-xl bg-[#1a1a1a] p-4 transition-colors hover:bg-[#1f1f1f]">
                                            {{-- Banner colored by the grade percentage --}}
                                            <div class="mb-3 h-3 overflow-hidden rounded-md">
                                                <div class="flex h-full items-end gap-3 {{ $pct >= 60 ? 'bg-[#1e3a5f]' : 'bg-[#3d1e3f]' }}">
                                                    <span class="text-xs font-semibold uppercase tracking-wide text-white/90">{{ $letter }}</span>
                                                </div>
                                            </div>

                                            <div class="flex flex-col gap-2">
                                                <span class="font-semibold text-white">
                                                    {{ $grade->submission->assignment->title }}
                                                </span>

                                                @if ($grade->feedback)
                                                    <span class="line-clamp-2 text-sm text-zinc-400">{{ \Illuminate\Support\Str::limit($grade->feedback, 80) }}</span>
                                                @endif

                                                <span class="mt-auto pt-1 flex items-center justify-between text-xs text-zinc-500">
                                                    <span>{{ $grade->submission->student->name }}</span>
                                                    <span>{{ $score }}/{{ $max }}</span>
                                                </span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>

                                <div class="mt-6">
                                    {{ $grades->onEachSide(1)->links() }}
                                </div>
                            </section>
                        @endif

                        {{-- UNGRADED SUBMISSIONS SECTION --}}
                        @if (!$ungradedSubmissions->isEmpty())
                            <section>
                                <h2 class="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    Waiting to be graded ({{ $ungradedSubmissions->total() }})
                                </h2>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($ungradedSubmissions as $submission)
                                        <div class="rounded-xl bg-[#1a1a1a] p-4 transition-colors hover:bg-[#1f1f1f] border border-yellow-500/20">
                                            <div class="mb-3 h-3 overflow-hidden rounded-md bg-[#3d1e3f]" aria-hidden="true"></div>

                                            <div class="flex flex-col gap-2">
                                                <span class="font-semibold text-white">
                                                    {{ $submission->assignment->title }}
                                                </span>

                                                <span class="text-sm text-yellow-400">Not graded yet</span>

                                                <span class="mt-auto pt-1 flex items-center justify-between text-xs text-zinc-500">
                                                    <span>{{ $submission->student->name }}</span>
                                                    <a href="{{ route('grades.create', $submission) }}"
                                                       class="text-blue-400 hover:text-blue-300 underline text-sm">
                                                        Grade
                                                    </a>
                                                </span>
                                            </div>

                                            <div class="mt-3 pt-3 border-t border-white/5 flex gap-2">
                                                <a href="{{ route('submissions.show', $submission) }}"
                                                   class="text-xs text-zinc-400 hover:text-white underline">
                                                    View submission
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-6">
                                    {{ $ungradedSubmissions->onEachSide(1)->links() }}
                                </div>
                            </section>
                        @endif
                    @endif

                @else
                    {{-- STUDENT VIEW --}}
                    @if ($grades->isEmpty())
                        <div class="rounded-xl bg-[#1a1a1a] px-5 py-10 text-center">
                            <p class="text-zinc-400">
                                No grades have been entered yet.
                            </p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($grades as $grade)
                                @php
                                    $score = (int) ($grade->score ?? 0);
                                    $max   = (int) ($grade->submission->assignment->max_score ?? 100);
                                    $pct   = $max > 0 ? round(($score / $max) * 100, 1) : 0;

                                    $letter = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));
                                @endphp

                                <a href="{{ route('assignments.show', $grade->submission->assignment) }}"
                                   class="block rounded-xl bg-[#1a1a1a] p-4 transition-colors hover:bg-[#1f1f1f]">
                                    {{-- Banner colored by the grade percentage --}}
                                    <div class="mb-3 h-3 overflow-hidden rounded-md">
                                        <div class="flex h-full items-end gap-3 {{ $pct >= 60 ? 'bg-[#1e3a5f]' : 'bg-[#3d1e3f]' }}">
                                            <span class="text-xs font-semibold uppercase tracking-wide text-white/90">{{ $letter }}</span>
                                        </div>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <span class="font-semibold text-white">
                                            {{ $grade->submission->assignment->title }}
                                        </span>

                                        @if ($grade->feedback)
                                            <span class="line-clamp-2 text-sm text-zinc-400">{{ \Illuminate\Support\Str::limit($grade->feedback, 80) }}</span>
                                        @endif

                                        <span class="mt-auto pt-1 flex items-center justify-between text-xs text-zinc-500">
                                            @if (auth()->user()->isStudent())
                                                <span>Grade by {{ $grade->teacher?->name ?? 'Unknown teacher' }}</span>
                                            @else
                                                <span>{{ $grade->submission->student->name }}</span>
                                            @endif
                                            <span>{{ $score }}/{{ $max }}</span>
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <div class="mt-8">
                            {{ $grades->onEachSide(1)->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </body>
</html>