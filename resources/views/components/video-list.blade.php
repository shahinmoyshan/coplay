@props(['video', 'key' => null])

<div class="flex group text-primary-400 mt-2">
    <a href="{{ $video->url() }}" class="w-32 sm:w-36 md:w-40">
        @if ($posterUrl = $video->posterUrl('w154'))
            <img src="{{ $posterUrl }}" alt="{{ $video->title }}"
                class="group-hover:opacity-75 rounded-md w-full object-cover transition ease-in-out duration-150">
        @else
            <div class="text-primary-400 opacity-25">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-10/12" viewBox="0 0 24 24">
                    <path fill="currentColor"
                        d="M20 3H4c-1.103 0-2 .897-2 2v14c0 1.103.897 2 2 2h16c1.103 0 2-.897 2-2V5c0-1.103-.897-2-2-2zm.001 6c-.001 0-.001 0 0 0h-.466l-2.667-4H20l.001 4zm-5.466 0-2.667-4h2.596l2.667 4h-2.596zm-2.404 0H9.535L6.869 5h2.596l2.666 4zM4 5h.465l2.667 4H4V5z">
                    </path>
                </svg>
            </div>
        @endif
    </a>
    <div class="w-full px-4 flex flex-col justify-between text-sm">
        <div>
            <a href="{{ $video->url() }}" class="flex items-start text-primary-200 font-semibold">{{ $video->title }}</a>
            @if ($date = $video->formattedReleaseDate())
                <span class="text-primary-400 block my-0.5">{{ $date }}</span>
            @endif
            @if (!empty($video->genres))
                <p class="text-xs">
                    @foreach ($video->genres as $genre)
                        <a class="hover:text-accent-500"
                            href="{{ $genre->url($video->type) }}">{{ $genre->name }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </p>
            @endif
        </div>
        @isset($key)
            <span class="text-primary-400 text-2xl font-light mr-1">{{ $key }}</span>
        @endisset
    </div>
</div>
