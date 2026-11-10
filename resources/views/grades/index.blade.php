<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Grades - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        {{-- Fixed left nav (~220px); collapses to top bar + drawer on mobile --}}
        <x-dashboard-sidebar active="{{ auth()->user()->isTeacher() ? 'teacher' : 'student' }}" role="{{ auth()->user()->isTeacher() ? 'teacher' : 'student' }}" />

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
                            {{ $grades->total() }}
                            {{ \Illuminate\Support\Str::plural('grade', $grades->total()) }}
                            {{ auth()->user()->isTeacher() ? 'entered by you.' : 'are recorded here.' }}
                        </p>
                    </div>
                </header>

                @if ($grades->isEmpty())
                    <div class="rounded-xl bg-[#1a1a1a] px-5 py-10 text-center">
                        <p class="text-zinc-400">
                            {{ auth()->user()->isTeacher()
                                ? 'You have not graded any submissions yet.'
                                : 'No grades have been entered yet.' }}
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
            </div>
        </div>
    </body>
</html>
