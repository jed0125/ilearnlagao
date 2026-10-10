<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Lessons - iLearnLagao</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#0a0a0a] text-white">
        @php
            $isTeacher = auth()->user()->isTeacher();
        @endphp

        <x-dashboard-sidebar active="lessons" role="{{ $isTeacher ? 'teacher' : 'student' }}" />

        <div class="min-h-screen lg:pl-[220px]">
            <div class="mx-auto max-w-7xl px-4 pb-10 pt-20 sm:px-6 lg:px-8 lg:pt-8">

                {{-- Flash message after posting / editing / deleting a lesson --}}
                @if (session('status'))
                    <div class="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-400">
                        {{ session('status') }}
                    </div>
                @endif

                {{-- Page header. Teachers get the "Post a lesson" action; students just browse. --}}
                <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-semibold tracking-tight text-white">
                            {{ $isTeacher ? 'My posted lessons' : 'Lessons' }}
                        </h1>
                        <p class="mt-1 text-sm text-zinc-400">
                            {{ $lessons->total() }}
                            {{ \Illuminate\Support\Str::plural('lesson', $lessons->total()) }}
                            {{ $isTeacher ? 'posted by you.' : 'posted by your teachers.' }}
                        </p>
                    </div>

                    @if ($isTeacher)
                        <a href="{{ route('lessons.create') }}"
                           class="rounded-lg bg-blue-500 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            Post a lesson
                        </a>
                    @endif
                </header>

                @if ($lessons->isEmpty())
                    <div class="rounded-xl bg-[#1a1a1a] px-5 py-10 text-center">
                        <p class="text-zinc-400">
                            {{ $isTeacher
                                ? 'You have not posted any lessons yet.'
                                : 'No lessons have been posted yet.' }}
                        </p>

                        @if ($isTeacher)
                            <a href="{{ route('lessons.create') }}" class="mt-3 inline-block text-sm font-medium text-blue-400 hover:text-blue-300">
                                Post your first lesson
                            </a>
                        @endif
                    </div>
                @else
                    {{-- Students see who posted each lesson; teachers only ever see their own --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($lessons as $lesson)
                            @include('lessons.partials.card', [
                                'lesson' => $lesson,
                                'showTeacher' => ! $isTeacher,
                            ])
                        @endforeach
                    </div>

                    {{-- Pagination links, styled for the dark theme --}}
                    <div class="mt-8">
                        {{ $lessons->onEachSide(1)->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Tailwind's default paginator markup is light-themed; recolour it here --}}
        <style>
            nav[role="navigation"] > div { display: flex; gap: .25rem; }
            nav[role="navigation"] svg { width: 1.25rem; height: 1.25rem; }
            nav[role="navigation"] span,
            nav[role="navigation"] a {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 2.25rem;
                padding: .5rem .75rem;
                border-radius: .5rem;
                font-size: .875rem;
                font-weight: 500;
            }
            nav[role="navigation"] a { color: #a1a1aa; }
            nav[role="navigation"] a:hover { color: #fff; background-color: rgba(255, 255, 255, .05); }
            nav[role="navigation"] span[aria-current="page"] { color: #fff; background-color: #3b82f6; }
            nav[role="navigation"] span[aria-disabled="true"] { color: #52525b; }
        </style>
    </body>
</html>
