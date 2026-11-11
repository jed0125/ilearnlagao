<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Student Dashboard - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        {{-- Fixed left nav (~220px); collapses to top bar + drawer on mobile --}}
        <x-dashboard-sidebar active="dashboard" role="student" />

        {{-- Main + right widgets sit beside the fixed sidebar --}}
        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 pb-10 pt-20 lg:flex-row lg:px-8 lg:pt-8">

                {{-- Center column: lessons + assignments --}}
                <main class="min-w-0 flex-1 space-y-10">
                    <section>
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <h2 class="text-2xl font-semibold tracking-tight text-white">Recent lessons</h2>

                            <a href="{{ route('lessons.index') }}" class="text-sm font-medium text-zinc-400 transition-colors hover:text-white">
                                View all
                            </a>
                        </div>

                        @if ($lessons->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-5 py-6 text-center">
                                <p class="text-zinc-400">No lessons have been posted yet.</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                {{-- Newest 4 lessons from any teacher; section scoping comes later --}}
                                @foreach ($lessons as $lesson)
                                    @include('lessons.partials.card', [
                                        'lesson' => $lesson,
                                        'showTeacher' => true,
                                    ])
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section>
                        <div class="mb-4 flex items-center justify-between gap-4">
                            <h2 class="text-2xl font-semibold tracking-tight text-white">Upcoming assignments</h2>

                            <a href="{{ route('assignments.index') }}" class="text-sm font-medium text-zinc-400 transition-colors hover:text-white">
                                View all
                            </a>
                        </div>

                        @if ($assignments->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-5 py-6 text-center">
                                <p class="text-zinc-400">No upcoming assignments.</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                @foreach ($assignments as $assignment)
                                    @include('assignments.partials.card', [
                                        'assignment' => $assignment,
                                        'showTeacher' => true,
                                    ])
                                @endforeach
                            </div>
                        @endif
                    </section>
                </main>

                {{-- Right rail: to-do list + recent grades --}}
                <aside class="w-full shrink-0 space-y-8 lg:w-72">
                    <section>
                        <h2 class="mb-4 text-xl font-semibold tracking-tight text-white">To do</h2>

                        @php
                            $todoAssignments = \App\Models\Assignment::with('teacher')
                                ->where('due_at', '>=', now())
                                ->whereDoesntHave('submissions', function ($query) {
                                    $query->where('student_id', auth()->id());
                                })
                                ->orderBy('due_at')
                                ->take(3)
                                ->get();
                        @endphp

                        @if ($todoAssignments->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-5 py-4 text-center">
                                <p class="text-zinc-400">All caught up!</p>
                            </div>
                        @else
                            @foreach ($todoAssignments as $assignment)
                                <div class="rounded-xl bg-[#1a1a1a] px-5 py-4 mb-3 last:mb-0">
                                    <p class="font-medium text-white">{{ $assignment->title }}</p>
                                    <p class="mt-1 text-sm text-zinc-400">Due {{ $assignment->due_at->format('l, F j, g:i A') }}</p>
                                    <p class="mt-1 text-xs text-zinc-500">By {{ $assignment->teacher?->name ?? 'Unknown teacher' }}</p>
                                </div>
                            @endforeach
                        @endif
                    </section>

                    <section>
                        <h2 class="mb-4 text-xl font-semibold tracking-tight text-white">Recent grades</h2>

                        @php
                            $recentGrades = \App\Models\Grade::whereHas('submission', function ($query) {
                                $query->where('student_id', auth()->id());
                            })
                                ->with(['submission.assignment', 'teacher'])
                                ->latest()
                                ->take(3)
                                ->get();
                        @endphp

                        @if ($recentGrades->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-5 py-4 text-center">
                                <p class="text-sm text-zinc-400">You don't have any grades yet.</p>
                            </div>
                        @else
                            @foreach ($recentGrades as $grade)
                                <a href="{{ route('grades.index') }}"
                                   class="block rounded-xl bg-[#1a1a1a] px-5 py-4 mb-3 last:mb-0 hover:bg-[#1f1f1f]">
                                    <span class="font-medium text-white">{{ $grade->submission->assignment->title }}</span>
                                    <p class="mt-2 text-xs text-zinc-500">
                                        Grade by {{ $grade->teacher?->name }}
                                        - {{ (int) ($grade->score ?? 0) }}/{{ (int) ($grade->submission->assignment->max_score ?? 100) }}
                                    </p>
                                </a>
                            @endforeach
                        @endif
                    </section>
                </aside>
            </div>
        </div>
    </body>
</html>
