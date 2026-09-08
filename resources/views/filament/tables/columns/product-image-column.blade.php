@php
    use Illuminate\Support\Facades\Storage;

    $path = $getRecord()->images->first()?->image;
    $url = filled($path) ? Storage::disk('public')->url($path) : null;
@endphp

<div class="relative inline-flex items-center overflow-visible" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
    @if ($url)
        <img
            src="{{ $url }}"
            alt=""
            class="h-12 w-12 rounded-full object-cover border border-gray-200 shadow-sm"
        >

        <div
            x-cloak
            x-show="open"
            x-transition.opacity.duration.150ms
            class="pointer-events-none absolute left-full top-1/2 z-50 ml-3 -translate-y-1/2"
        >
            <div class="rounded-xl border border-gray-200 bg-white p-2 shadow-2xl">
                <img
                    src="{{ $url }}"
                    alt=""
                    class="block w-[350px] max-w-none rounded-lg object-contain"
                >
            </div>
        </div>
    @else
        <span class="text-sm text-gray-400">—</span>
    @endif
</div>
