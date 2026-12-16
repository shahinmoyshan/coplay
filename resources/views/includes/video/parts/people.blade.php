<div x-show="tabOpen === 'people'" x-cloak class="text-primary-300">
    @if (!empty($video->createdBy))
        <p class="text-primary-400 uppercase mb-1">{{ __('Created By') }}</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 mb-4 lg:grid-cols-6 xl:grid-cols-7 gap-4">
            @foreach ($video->createdBy as $creator)
                <x-people :person="$creator" />
            @endforeach
        </div>
    @endif
    @if (!empty($video->cast))
        <p class="text-primary-400 uppercase mb-1">{{ __('Actors') }}</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 xl:grid-cols-7 gap-4">
            @foreach ($video->cast as $castMember)
                <x-people :person="$castMember" />
            @endforeach
        </div>
    @endif
    @if (!empty($video->crew))
        <p class="text-primary-400 uppercase mt-4 mb-1">{{ __('Crew') }}</p>
        <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 xl:grid-cols-7 gap-4">
            @foreach ($video->crew as $crewMember)
                <x-people :person="$crewMember" />
            @endforeach
        </div>
    @endif
</div>
