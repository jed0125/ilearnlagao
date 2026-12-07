<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Enter Grade - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        {{-- Fixed left nav (~220px); collapses to top bar + drawer on mobile --}}
        <x-dashboard-sidebar active="grades" role="{{ auth()->user()->isTeacher() ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <a href="{{ route('submissions.show', $submission) }}" class="text-sm text-zinc-400 hover:text-white">
                    &larr; Back to submission
                </a>

                <form method="POST" action="{{ route('grades.store') }}" class="mt-6 space-y-5 rounded-xl bg-[#111] border border-zinc-800 p-5 space-y-5">
                    @csrf

                    <input type="hidden" name="submission_id" value="{{ $submission->id }}">
                    <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">

                    <div class="flex items-center justify-between gap-4">
                        <h3 class="text-lg font-semibold tracking-tight text-white">
                            Enter grade: {{ $grade ? 'Update' : 'Submit' }} for
                            <span class="text-blue-400">{{ $assignment->title }}</span>
                        </h3>
                        <span class="rounded-full bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-zinc-300">
                            Assigned by {{ $assignment->teacher?->name ?? 'Unknown teacher' }}
                        </span>
                    </div>

                    <div>
                        <label for="score" class="mb-1.5 block text-sm font-medium text-zinc-400">
                            Score <span class="text-red-400">*</span> (out of {{ $assignment->max_score ?? 100 }})
                        </label>
                        <input
                            type="number"
                            id="score"
                            name="score"
                            min="0"
                            max="{{ $assignment->max_score ?? 100 }}"
                            placeholder="0"
                            class="w-full rounded-lg border border-zinc-700 bg-[#0a0a0a] px-4 py-2.5 text-white focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            required
                        >
                        <p class="mt-1 text-xs text-zinc-500">Enter a numeric score between 0 and {{ $assignment->max_score ?? 100 }}</p>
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
                            placeholder="Comments, suggestions, or notes for the student..."
                            class="w-full rounded-lg border border-zinc-700 bg-[#0a0a0a] px-4 py-2.5 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                        >{{ old('feedback') }}</textarea>
                        <p class="mt-1 text-xs text-zinc-500">Maximum 2000 characters.</p>
                        <x-input-error :messages="$errors->get('feedback')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2 border-t border-zinc-800">
                        <button
                            type="submit"
                            class="rounded-lg bg-emerald-500 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                        >{{ $grade ? 'Update grade' : 'Submit grade' }}</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-8 rounded-xl bg-yellow-500/10 border border-yellow-500/30 p-4">
            <p class="text-sm text-yellow-400">
                <strong>Note:</strong> Grades shown here are for class activities and are not official report card grades.
            </p>
        </div>
    </body>
</html>
