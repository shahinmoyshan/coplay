<div x-show="tabOpen === 'details'" class="text-primary-300">
    @if ($upcoming = $video->upcomingEpisode())
        <p class="text-primary-400 uppercase mb-1">{{ __('Upcoming Episode') }}</p>
        <p class="mb-4">{{ $upcoming['name'] }} ({{ $upcoming['countdown'] }})</p>
    @endif
    @if ($date = $video->summary->formattedReleaseDate())
        <p class="text-primary-400 uppercase mb-1">{{ __('Release Date') }}</p>
        <p class="text-primary-300 text-sm">{{ $date }}</p>
    @endif
    @if ($runtime = $video->formattedRuntime())
        <p class="text-primary-400 uppercase mt-4 mb-1">{{ __('Runtime') }}</p>
        <p>{{ $runtime }} <small class="text-primary-400">(HH:MM)</small></p>
    @endif
    @if ($video->isTv() && $video->numberOfEpisodes !== null)
        <p class="text-primary-400 uppercase mt-4 mb-1">{{ __('Total Episode/Season') }}</p>
        <p>{{ $video->numberOfEpisodes }}/{{ $video->numberOfSeasons }}</p>
    @endif
    <p class="text-primary-400 uppercase mt-4 mb-1">{{ __('Synopsis') }}</p>
    @if ($video->tagline)
        <h3 class="text-xl font-semibold mb-2 text-primary-200">{{ $video->tagline }}</h3>
    @endif
    <p>{{ $video->summary->overview }}</p>
    @if ($video->hasDifferentOriginalTitle())
        <p class="text-primary-400 uppercase mt-4 mb-1">{{ __('Original Title') }}</p>
        <p>{{ $video->summary->originalTitle }}</p>
    @endif
    @include('includes.video.parts.gallery')
</div>
