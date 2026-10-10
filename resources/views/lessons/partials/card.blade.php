{{--
    A single lesson card, shared by the lessons index page and both dashboards.

    Expects:
      $lesson      — App\Models\Lesson
      $showTeacher — bool, whether to print the author's name (students want it, owners don't)

    The coloured banner stands in for the cover image the placeholder cards had.
    The colour is picked deterministically from the subject so a given subject
    always gets the same banner, instead of randomising on every page load.
--}}
@php
    $palette = ['bg-[#1e3a5f]', 'bg-[#1a3d2e]', 'bg-[#3d1e3f]', 'bg-[#3d331e]', 'bg-[#1e3a3d]'];
    $banner = $palette[crc32((string) $lesson->subject) % count($palette)];

    // An excerpt of the body, so the card hints at the lesson without dumping it all
    $excerpt = \Illuminate\Support\Str::limit(strip_tags($lesson->content), 90);

    $canManage = auth()->user()->isTeacher() && $lesson->teacher_id === auth()->id();
@endphp

<article class="flex flex-col overflow-hidden rounded-xl bg-[#1a1a1a] transition-colors hover:bg-[#1f1f1f]">
    {{-- Subject banner — also the link into the lesson --}}
    <a href="{{ route('lessons.show', $lesson) }}"
       class="flex h-24 items-end {{ $banner }} p-4 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
        <span class="text-xs font-semibold uppercase tracking-wide text-white/90">
            {{ $lesson->subject }}
        </span>
    </a>

    <div class="flex flex-1 flex-col p-4">
        <h3 class="font-semibold text-white">
            <a href="{{ route('lessons.show', $lesson) }}" class="hover:text-blue-400">
                {{ $lesson->title }}
            </a>
        </h3>

        @if ($excerpt)
            <p class="mt-1 line-clamp-2 text-sm text-zinc-400">{{ $excerpt }}</p>
        @endif

        <div class="mt-auto pt-3 text-xs text-zinc-500">
            @if ($showTeacher ?? false)
                <span>{{ $lesson->teacher?->name ?? 'Unknown teacher' }} &middot; </span>
            @endif
            <span>posted {{ $lesson->created_at->diffForHumans() }}</span>
        </div>

        {{-- Owners get inline actions; students never see these --}}
        @if ($canManage)
            <div class="mt-3 flex items-center gap-3 border-t border-white/5 pt-3 text-xs font-medium">
                <a href="{{ route('lessons.edit', $lesson) }}" class="text-blue-400 hover:text-blue-300">Edit</a>

                <form method="POST" action="{{ route('lessons.destroy', $lesson) }}"
                      onsubmit="return confirm('Delete this lesson? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-400 hover:text-red-300">Delete</button>
                </form>
            </div>
        @endif
    </div>
</article>
