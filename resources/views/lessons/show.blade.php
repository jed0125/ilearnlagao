<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $lesson->title }} - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        @php
            $isTeacher = auth()->user()->isTeacher();
            $isOwner = $isTeacher && $lesson->teacher_id === auth()->id();
        @endphp

        <x-dashboard-sidebar active="lessons" role="{{ $isTeacher ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-3xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                <a href="{{ route('lessons.index') }}" class="text-sm text-zinc-400 hover:text-white">
                    &larr; Back to lessons
                </a>

                <article class="mt-4 overflow-hidden rounded-xl bg-[#1a1a1a]">
                    {{-- Banner, coloured from the subject to match the lesson cards --}}
                    @php
                        $palette = ['bg-[#1e3a5f]', 'bg-[#1a3d2e]', 'bg-[#3d1e3f]', 'bg-[#3d331e]', 'bg-[#1e3a3d]'];
                        $banner = $palette[crc32((string) $lesson->subject) % count($palette)];
                    @endphp
                    <div class="h-32 {{ $banner }}" aria-hidden="true"></div>

                    <div class="p-6 sm:p-8">
                        <span class="inline-block rounded-full bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-zinc-300">
                            {{ $lesson->subject }}
                        </span>

                        <h1 class="mt-3 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                            {{ $lesson->title }}
                        </h1>

                        <p class="mt-2 text-sm text-zinc-400">
                            Posted by
                            <span class="text-zinc-300">{{ $lesson->teacher?->name ?? 'Unknown teacher' }}</span>
                            on
                            <time datetime="{{ $lesson->created_at->toIso8601String() }}">
                                {{ $lesson->created_at->format('F j, Y') }}
                            </time>

                            {{-- Show the edit timestamp only when the lesson has actually changed --}}
                            @if ($lesson->updated_at?->isAfter($lesson->created_at))
                                &middot; updated {{ $lesson->updated_at->diffForHumans() }}
                            @endif
                        </p>

                        {{-- Editor actions sit above the body so the owner can revise without scrolling --}}
                        @if ($isOwner)
                            <div class="mt-5 flex items-center gap-3 border-b border-white/5 pb-5 text-sm font-medium">
                                <a href="{{ route('lessons.edit', $lesson) }}"
                                   class="rounded-lg border border-zinc-700 px-4 py-2 text-zinc-200 transition-colors hover:border-blue-500 hover:text-white">
                                    Edit lesson
                                </a>

                                <form method="POST" action="{{ route('lessons.destroy', $lesson) }}"
                                      onsubmit="return confirm('Delete this lesson? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-500/40 px-4 py-2 text-red-400 transition-colors hover:border-red-500 hover:text-red-300">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        @endif

                        {{--
                            The lesson body. Content is stored as plain text, so the only
                            formatting worth keeping is the author's line breaks, which
                            whitespace-pre-line renders. {{ }} escapes the text, so a
                            teacher pasting HTML gets it shown literally, not executed.
                        --}}
                        <div class="mt-6 whitespace-pre-line text-[15px] leading-relaxed text-zinc-300">
                            {{ $lesson->content }}
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </body>
</html>
