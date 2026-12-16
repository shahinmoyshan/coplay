@props(['video'])

<div class="mt-8">
    <a href="{{ $video->url() }}">
        @if ($posterUrl = $video->posterUrl('w185'))
            <img src="{{ $posterUrl }}" alt="{{ $video->title }}"
                class="hover:opacity-75 w-full rounded-md transition ease-in-out duration-150">
        @else
            <div class="text-center text-primary-400 opacity-25">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8/12 m-auto" viewBox="0 0 24 24">
                    <path fill="currentColor"
                        d="M20 3H4c-1.103 0-2 .897-2 2v14c0 1.103.897 2 2 2h16c1.103 0 2-.897 2-2V5c0-1.103-.897-2-2-2zm.001 6c-.001 0-.001 0 0 0h-.466l-2.667-4H20l.001 4zm-5.466 0-2.667-4h2.596l2.667 4h-2.596zm-2.404 0H9.535L6.869 5h2.596l2.666 4zM4 5h.465l2.667 4H4V5z">
                    </path>
                </svg>
            </div>
        @endif
    </a>
    <div class="mt-2">
        <a href="{{ $video->url() }}" class="mt-2 hover:text-primary-300">{{ $video->title }}</a>
        <div class="flex items-center text-primary-400 text-sm mt-1">
            <svg class="fill-current text-orange-500 w-4" viewBox="0 0 24 24">
                <path
                    d="M17.56 21a1 1 0 01-.46-.11L12 18.22l-5.1 2.67a1 1 0 01-1.45-1.06l1-5.63-4.12-4a1 1 0 01-.25-1 1 1 0 01.81-.68l5.7-.83 2.51-5.13a1 1 0 011.8 0l2.54 5.12 5.7.83a1 1 0 01.81.68 1 1 0 01-.25 1l-4.12 4 1 5.63a1 1 0 01-.4 1 1 1 0 01-.62.18z"
                    data-name="star"></path>
            </svg>
            <span class="ml-1">{{ $video->ratingPercent() }}%</span>
            @if ($year = $video->releaseYear())
                <span class="ml-1">({{ $year }})</span>
            @endif
        </div>
        @if (!empty($video->genres))
            <div class="text-primary-400 mt-1 text-xs">
                @foreach ($video->genres as $genre)
                    <a class="hover:text-accent-500"
                        href="{{ $genre->url($video->type) }}">{{ $genre->name }}</a>@unless ($loop->last), @endunless
                @endforeach
            </div>
        @endif
    </div>
</div>
