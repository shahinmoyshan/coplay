@props(['video', 'index'])

<a href="{{ $video->url() }}"
    {{ $attributes->class(['flex items-center rounded-sm hover:text-primary-300 focus:text-primary-200 focus:outline-none focus:ring-2 focus:ring-accent-500 px-1 py-2', 'border-t border-primary-700' => $index > 0]) }}>
    @if ($posterUrl = $video->posterUrl('w92'))
        <img src="{{ $posterUrl }}" class="w-3/12 object-cover rounded-sm" alt="{{ $video->title }}">
    @else
        <svg xmlns="http://www.w3.org/2000/svg" class="text-primary-400 opacity-25 w-3/12" viewBox="0 0 24 24">
            <path fill="currentColor"
                d="M20 3H4c-1.103 0-2 .897-2 2v14c0 1.103.897 2 2 2h16c1.103 0 2-.897 2-2V5c0-1.103-.897-2-2-2zm.001 6c-.001 0-.001 0 0 0h-.466l-2.667-4H20l.001 4zm-5.466 0-2.667-4h2.596l2.667 4h-2.596zm-2.404 0H9.535L6.869 5h2.596l2.666 4zM4 5h.465l2.667 4H4V5z">
            </path>
        </svg>
    @endif
    <div class="pl-2 sm:pl-3 w-9/12 text-xs sm:text-sm">
        <p>{{ $video->title }}</p>
        @if ($year = $video->releaseYear())
            <small class="block text-primary-300">({{ $year }})</small>
        @endif
        <small class="text-xs block">{{ $video->isTv() ? __('Tv') : __('Movie') }}</small>
    </div>
</a>
