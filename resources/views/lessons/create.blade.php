<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Post a lesson - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        <x-dashboard-sidebar active="lessons" role="teacher" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <header class="mb-6">
                    <h1 class="text-2xl font-semibold tracking-tight text-white">Post a lesson</h1>
                    <p class="mt-1 text-sm text-zinc-400">Share the material you covered with your students.</p>
                </header>

                {{-- old() repopulates every field so a failed validation round-trip doesn't wipe the lesson --}}
                <form method="POST" action="{{ route('lessons.store') }}" class="space-y-5 rounded-xl bg-[#1a1a1a] p-6">
                    @csrf

                    <div>
                        <label for="title" class="mb-1.5 block text-sm text-zinc-400">Title</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            placeholder="e.g. Cell structure and organelles"
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            value="{{ old('title') }}"
                            required
                            autofocus
                        >
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div>
                        <label for="subject" class="mb-1.5 block text-sm text-zinc-400">Subject</label>
                        <input
                            type="text"
                            id="subject"
                            name="subject"
                            placeholder="e.g. Biology"
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            value="{{ old('subject') }}"
                            required
                        >
                        <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                    </div>

                    <div>
                        <label for="content" class="mb-1.5 block text-sm text-zinc-400">Content</label>
                        <textarea
                            id="content"
                            name="content"
                            rows="12"
                            placeholder="Write the lesson body here — objectives, discussion, examples, and any assignments for the class."
                            class="w-full rounded-lg border border-zinc-700 bg-[#111] px-4 py-3 text-white placeholder-zinc-500 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                            required
                        >{{ old('content') }}</textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-3 border-t border-white/5 pt-5">
                        <button
                            type="submit"
                            class="rounded-lg bg-blue-500 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                            Post lesson
                        </button>

                        <a href="{{ route('lessons.index') }}" class="text-sm text-zinc-400 hover:text-white">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </body>
</html>
