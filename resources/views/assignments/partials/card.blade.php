{{--
    A single assignment card, shared by the assignments index page and both dashboards.

    Expects:
      $assignment  — App\Models\Assignment
      $showTeacher — bool, whether to print the author's name (students want it, owners don't)

    The coloured banner stands in for the cover image the placeholder cards had.
    The colour is picked deterministically from the title so a given title
    always gets the same banner, instead of randomising on every page load.
--}}
@php
    $palette = ['bg-[#1e3a5f]', 'bg-[#1a3d2e]', 'bg-[#3d1e3f]', 'bg-[#3d331e]', 'bg-[#1e3a3d]'];
    $banner = $palette[crc32((string) $assignment->title) % count($palette)];

    $excerpt = \Illuminate\Support\Str::limit(strip_tags($assignment->instructions), 90);

    $canManage = auth()->user()->isTeacher() && $assignment->teacher_id === auth()->id();
    $isStudent = auth()->user()->isStudent();
    $isSubmitted = $isStudent && $assignment->submissions()->where('student_id', auth()->id())->exists();
    $isLate = now()->greaterThan($assignment->due_at);
@endphp

<article class="flex flex-col overflow-hidden rounded-xl bg-[#1a1a1a] transition-colors hover:bg-[#1f1f1f]">
    {{-- Banner — also the link into the assignment --}}
    <a href="{{ route('assignments.show', $assignment) }}"
       class="flex h-24 items-end {{ $banner }} p-4 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
        <span class="text-xs font-semibold uppercase tracking-wide text-white/90">
            Due {{ $assignment->due_at->format('M j, g:i A') }}
        </span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <h3 class="font-semibold text-white">
            <a href="{{ route('assignments.show', $assignment) }}" class="hover:text-blue-400">
                {{ $assignment->title }}
            </a>
        </h3>

        @if ($excerpt)
            <p class="mt-1 line-clamp-2 text-sm text-zinc-400">{{ $excerpt }}</p>
        @endif

        <div class="mt-auto pt-3 text-xs text-zinc-500">
            @if ($showTeacher ?? false)
                <span>{{ $assignment->teacher?->name ?? 'Unknown teacher' }} &middot; </span>
            @endif
            <span>Created {{ $assignment->created_at->diffForHumans() }}</span>
        </div>

        @if ($canManage && isset($assignment->submissions_count))
            <div class="mt-2 text-xs text-zinc-400">
                {{ $assignment->submissions_count }} submission{{ $assignment->submissions_count !== 1 ? 's' : '' }}
            </div>
        @endif

        {{-- Student: grade badge on their own submission --}}
        @if ($isStudent)
            @foreach ($assignment->submissions()->where('student_id', auth()->id())->with('grade')->get() as $submission)
                @php
                    $grade = $submission->grade;
                    $score = (int) ($grade?->score ?? 0);
                    $max   = (int) ($submission->assignment->max_score ?? 100);
                @endphp
                @if ($grade)
                    <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-[#1e3a5f]/10 px-2 py-1 text-xs font-medium text-blue-400">
                        Graded {{ $score }}/{{ $max }}
                    </span>
                @else
                    <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-zinc-700 px-2 py-1 text-xs font-medium text-zinc-500">
                        Not graded
                    </span>
                @endif
            @endforeach
        @endif

        @if ($isStudent)
            <div class="mt-3 pt-3 border-t border-white/5 text-xs text-zinc-500">
                @if ($isSubmitted)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-1 text-emerald-400">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        Submitted
                    </span>
                @elseif ($isLate)
                    <span class="inline-flex items-center gap-1 rounded-full bg-red-500/10 px-2 py-1 text-red-400">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        Past due
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-500/10 px-2 py-1 text-blue-400">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Open
                    </span>
                @endif
            </div>
        @endif

        {{-- Owners get inline actions; students never see these --}}
        @if ($canManage)
            <div class="mt-3 flex items-center gap-3 border-t border-white/5 pt-3 text-xs font-medium">
                <a href="{{ route('assignments.edit', $assignment) }}" class="text-blue-400 hover:text-blue-300">Edit</a>

                <form method="POST" action="{{ route('assignments.destroy', $assignment) }}"
                      onsubmit="return confirm('Delete this assignment? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-400 hover:text-red-300">Delete</button>
                </form>
            </div>
        @endif
    </div>
</article>