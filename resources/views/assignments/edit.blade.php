<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Edit assignment - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        <x-dashboard-sidebar active="assignments" role="teacher" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <header class="mb-6">
                    <h1 class="text-2xl font-semibold tracking-tight text-white">Edit assignment</h1>
                    <p class="mt-1 text-sm text-zinc-400">Update the assignment details.</p>
                </header>

                <form method="POST" action="{{ route('assignments.update', $assignment) }}" class="space-y-5 rounded-xl bg-[#1a1a1a] p-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="title" class="mb-1.5 block text-sm text-zinc-400">Title</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            placeholder="e.g. Lab report on photosynthesis"
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            value="{{ old('title', $assignment->title) }}"
                            required
                            autofocus
                        >
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div>
                        <label for="instructions" class="mb-1.5 block text-sm text-zinc-400">Instructions</label>
                        <textarea
                            id="instructions"
                            name="instructions"
                            rows="10"
                            placeholder="Describe the assignment requirements, format, and any resources students should use."
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            required
                        >{{ old('instructions', $assignment->instructions) }}</textarea>
                        <x-input-error :messages="$errors->get('instructions')" class="mt-2" />
                    </div>

                    <div>
                        <label for="due_at" class="mb-1.5 block text-sm text-zinc-400">Due date & time</label>
                        <input
                            type="datetime-local"
                            id="due_at"
                            name="due_at"
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            value="{{ old('due_at', $assignment->due_at->format('Y-m-d\TH:i')) }}"
                            required
                        >
                        <x-input-error :messages="$errors->get('due_at')" class="mt-2" />
                    </div>

                    <div>
                        <label for="max_score" class="mb-1.5 block text-sm text-zinc-400">Max score</label>
                        <input
                            type="number"
                            id="max_score"
                            name="max_score"
                            min="1"
                            max="1000"
                            value="{{ old('max_score', $assignment->max_score ?? 100) }}"
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            required
                        >
                        <p class="mt-1 text-xs text-zinc-500">Maximum score for this assignment (default 100).</p>
                        <x-input-error :messages="$errors->get('max_score')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-3 border-t border-white/5 pt-5">
                        <button
                            type="submit"
                            class="rounded-lg bg-blue-500 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            Update assignment
                        </button>

                        <a href="{{ route('assignments.show', $assignment) }}" class="text-sm text-zinc-400 hover:text-white">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </body>
</html>