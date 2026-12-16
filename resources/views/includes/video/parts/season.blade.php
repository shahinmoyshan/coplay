@if ($video->isTv() && !empty($video->seasons))
    <div x-show="tabOpen === 'season'" x-cloak class="text-primary-300">
        @foreach ($video->seasons as $season)
            <p class="text-primary-400 uppercase mb-1">{{ $season->name }}</p>
            @if ($posterUrl = $season->posterUrl('w154'))
                <img src="{{ $posterUrl }}" alt="{{ $season->name }}" class="mb-1 rounded-sm mx-auto sm:mx-0">
            @endif
            @if ($airDate = $season->formattedAirDate())
                <p class="mb-1">{{ $airDate }}</p>
            @endif
            <p class="text-primary-200 text-sm mb-4">{{ $season->overview }}</p>
        @endforeach
    </div>
@endif
