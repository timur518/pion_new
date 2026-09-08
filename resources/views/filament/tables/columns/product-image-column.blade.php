@php
    use Illuminate\Support\Facades\Storage;

    $path = $getRecord()->images->first()?->image;
    $url = filled($path) ? Storage::disk('public')->url($path) : null;
@endphp

<div
    style="position: relative; display: inline-flex; align-items: center; overflow: visible;"
    x-data="{ open: false }"
    @mouseenter="open = true"
    @mouseleave="open = false"
>
    @if ($url)
        <img
            src="{{ $url }}"
            alt=""
            style="width: 48px; height: 48px; border-radius: 9999px; object-fit: cover; border: 1px solid #e5e7eb; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08); display: block;"
        >
        <div
            x-cloak
            x-bind:style="{ opacity: open ? '1' : '0' }"
            style="pointer-events: none; position: absolute; left: 100%; top: 50%; margin-left: 12px; transform: translateY(-50%); z-index: 9999; opacity: 0; transition: opacity 150ms ease-out;"
        >
            <div style="background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 8px; box-shadow: 0 20px 25px rgba(0, 0, 0, 0.15);">
                <img
                    src="{{ $url }}"
                    alt=""
                    style="display: block; width: 350px; height: 350px; max-width: none; max-height: none; border-radius: 8px; object-fit: cover;"
                >
            </div>
        </div>
    @else
        <span style="font-size: 14px; color: #9ca3af;">—</span>
    @endif
</div>
