<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Teacher Dashboard - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        <x-dashboard-sidebar active="dashboard" role="teacher" />

        {{-- Content sits directly beside the 220px sidebar; columns stay close together --}}
        <div class="min-h-screen lg:pl-[220px]">
            <div class="grid grid-cols-1 gap-6 px-4 pb-8 pt-20 sm:px-6 lg:grid-cols-[minmax(0,1fr)_240px] lg:gap-6 lg:px-6 lg:pt-6">

                <main class="min-w-0 space-y-6">
                    <section>
                        <div class="mb-3 flex items-center justify-between gap-4">
                            <h2 class="text-xl font-semibold tracking-tight text-white">My posted lessons</h2>

                            <div class="flex items-center gap-4 text-sm font-medium">
                                <a href="{{ route('lessons.index') }}" class="text-zinc-400 transition-colors hover:text-white">
                                    View all
                                </a>
                                <a href="{{ route('lessons.create') }}" class="text-blue-400 transition-colors hover:text-blue-300">
                                    Post a lesson
                                </a>
                            </div>
                        </div>

                        @if ($lessons->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-4 py-6 text-center">
                                <p class="text-sm text-zinc-400">You haven't posted any lessons yet.</p>
                                <a href="{{ route('lessons.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-400 hover:text-blue-300">
                                    Post your first lesson
                                </a>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {{-- Newest 4 of this teacher's own lessons --}}
                                @foreach ($lessons as $lesson)
                                    @include('lessons.partials.card', [
                                        'lesson' => $lesson,
                                        'showTeacher' => false,
                                    ])
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section>
                        <div class="mb-3 flex items-center justify-between gap-4">
                            <h2 class="text-xl font-semibold tracking-tight text-white">My assignments</h2>

                            <div class="flex items-center gap-4 text-sm font-medium">
                                <a href="{{ route('assignments.index') }}" class="text-zinc-400 transition-colors hover:text-white">
                                    View all
                                </a>
                                <a href="{{ route('assignments.create') }}" class="text-blue-400 transition-colors hover:text-blue-300">
                                    Create assignment
                                </a>
                            </div>
                        </div>

                        @if ($assignments->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-4 py-6 text-center">
                                <p class="text-sm text-zinc-400">You haven't created any assignments yet.</p>
                                <a href="{{ route('assignments.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-400 hover:text-blue-300">
                                    Create your first assignment
                                </a>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {{-- Newest 4 of this teacher's own assignments --}}
                                @foreach ($assignments as $assignment)
                                    @include('assignments.partials.card', [
                                        'assignment' => $assignment,
                                        'showTeacher' => false,
                                    ])
                                @endforeach
                            </div>
                        @endif
                    </section>
                </main>

                <aside class="space-y-6">
                    <section>
                        <h2 class="mb-3 text-xl font-semibold tracking-tight text-white">Pending grading</h2>

                        @php
                            $pendingSubmissions = \App\Models\Submission::whereHas('assignment', function ($query) {
                                    $query->where('teacher_id', auth()->id());
                                })
                                ->whereDoesntHave('grade', function ($query) {
                                    $query->where('teacher_id', auth()->id());
                                })
                                ->with(['student', 'assignment'])
                                ->oldest('submitted_at')
                                ->take(3)
                                ->get();

                            $totalPending = \App\Models\Submission::whereHas('assignment', function ($query) {
                                    $query->where('teacher_id', auth()->id());
                                })
                                ->whereDoesntHave('grade', function ($query) {
                                    $query->where('teacher_id', auth()->id());
                                })
                                ->count();
                        @endphp

                        @if ($pendingSubmissions->isEmpty() && $totalPending === 0)
                            <div class="rounded-xl bg-[#1a1a1a] px-4 py-3 text-center">
                                <p class="text-sm text-zinc-400">All caught up!</p>
                            </div>
                        @elseif ($pendingSubmissions->isEmpty())
                            <div class="rounded-xl bg-[#1a1a1a] px-4 py-3 text-center">
                                <p class="font-medium text-white">No more pending submissions.</p>
                                <p class="mt-1 text-sm text-zinc-500">Of {{ $totalPending }} submission{{ $totalPending !== 1 ? 's' : '' }} awaiting a grade.</p>
                            </div>
                        @else
                            <ul class="space-y-2">
                                @foreach ($pendingSubmissions as $submission)
                                    <li>
                                        <span class="inline-block rounded-full bg-[#1e3a5f]/10 px-3 py-1 text-xs font-medium text-blue-400">
                                            Submission from {{ $submission->student?->name ?? 'Unknown student' }}
                                        </span>
                                        <a href="{{ route('submissions.show', $submission) }}"
                                           class="mt-1 block rounded-lg border border-zinc-700 px-3 py-2 text-sm text-zinc-300 transition-colors hover:border-blue-500 hover:text-white">
                                            {{ $submission->assignment?->title ?? 'Assignment not available' }}
                                        </a>
                                        @if ($submission->file_path)
                                            <a href="{{ route('submissions.download', $submission) }}"
                                               class="mt-1 inline-block rounded-lg border border-zinc-700 px-3 py-1.5 text-sm text-zinc-300 transition-colors hover:border-blue-500 hover:text-white">
                                                Download file
                                            </a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-right text-xs text-zinc-500">
                                {{ $totalPending }} pending in total
                            </p>
                        @endif
                    </section>

                    <section>
                        <h2 class="mb-3 text-xl font-semibold tracking-tight text-white">Messages</h2>
                        <div class="rounded-xl bg-[#1a1a1a] px-4 py-3">
                            <p class="font-medium text-white">3 unread</p>
                            <p class="mt-0.5 text-sm text-blue-400">From students awaiting reply</p>
                        </div>
                    </section>
                </aside>
            </div>
        </div>
    </body>
</html>
