@use('Spark\Support\Str')

<div class="max-w-sm mx-auto mb-8 md:mb-0 md:w-4/12 lg:w-3/12">

    <h2 class="md:hidden mb-4 text-2xl font-bold text-center">
        {{ $video->title() }}
        @if ($year = $video->summary->releaseYear())
            <span class="text-primary-400 font-semibold">({{ $year }})</span>
        @endif
    </h2>

    <div class="border border-primary-700 text-center md:text-left">
        @if ($posterUrl = $video->summary->posterUrl('w342'))
            <img src="{{ $posterUrl }}" alt="{{ $video->title() }}" class="w-full bg-primary-900">
        @endif
        <div class="mb-2 py-3 px-4 rounded-b text-primary-300 bg-primary-800 grid grid-cols-2 gap-2 text-center"
            x-data="manageWatchList(@js($video->summary->toWatchlistPayload()))">
            <div>
                <button x-show="isWatchLater({{ $video->id() }})"
                    x-on:click="removeFromWatchLater({{ $video->id() }})">
                    <svg xmlns="http://www.w3.org/2000/svg" class="m-auto fill-current text-primary-200" width="30"
                        height="30" viewBox="0 0 24 24">
                        <path
                            d="M12.25 2c-5.514 0-10 4.486-10 10s4.486 10 10 10 10-4.486 10-10-4.486-10-10-10zM18 13h-6.75V6h2v5H18v2z">
                        </path>
                    </svg>
                    <span class="text-xs hidden md:block">{{ __('Remove') }}</span>
                </button>
                <button x-show="!isWatchLater({{ $video->id() }})" x-on:click="addToWatchLater({{ $video->id() }})"
                    class="text-primary-400 hover:text-primary-300 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="m-auto fill-current" width="30" height="30"
                        viewBox="0 0 24 24">
                        <path
                            d="M12 2C6.486 2 2 6.486 2 12s4.486 10 10 10 10-4.486 10-10S17.514 2 12 2zm0 18c-4.411 0-8-3.589-8-8s3.589-8 8-8 8 3.589 8 8-3.589 8-8 8z">
                        </path>
                        <path d="M13 7h-2v5.414l3.293 3.293 1.414-1.414L13 11.586z"></path>
                    </svg>
                    <span class="text-xs hidden md:block">{{ __('Watch Later') }}</span>
                </button>
            </div>
            @include('includes.video.parts.share')
        </div>
        @if ($video->status !== null && strtolower($video->status) !== 'released')
            <p class="text-center px-4 uppercase text-primary-300 text-sm italic font-semibold">
                ({{ $video->status }})
            </p>
        @endif
        <div class="py-2 px-4 border-primary-800">
            <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Rating') }}</p>
            <div class="flex items-center gap-1 justify-center md:justify-start">
                <svg class="fill-current text-orange-500 w-5" viewBox="0 0 24 24">
                    <path
                        d="M17.56 21a1 1 0 01-.46-.11L12 18.22l-5.1 2.67a1 1 0 01-1.45-1.06l1-5.63-4.12-4a1 1 0 01-.25-1 1 1 0 01.81-.68l5.7-.83 2.51-5.13a1 1 0 011.8 0l2.54 5.12 5.7.83a1 1 0 01.81.68 1 1 0 01-.25 1l-4.12 4 1 5.63a1 1 0 01-.4 1 1 1 0 01-.62.18z"
                        data-name="star"></path>
                </svg>
                <span class="text-primary-300">{{ $video->summary->voteAverage * 10 }}%</span>
            </div>
        </div>
        @if (!empty($video->summary->genres))
            <div class="border-t py-2 px-4 border-primary-800">
                <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Genres') }}</p>
                <div class="text-primary-300 text-sm">
                    @foreach ($video->summary->genres as $genre)
                        <a class="hover:text-accent-500"
                            href="{{ $genre->url($video->type()) }}">{{ $genre->name }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>
            </div>
        @endif
        @if (!empty($video->spokenLanguages))
            <div class="border-t py-2 px-4 border-primary-800">
                <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Languages') }}</p>
                <div class="text-primary-300 text-sm">
                    @foreach ($video->spokenLanguages as $lang)
                        <a class="hover:text-accent-500"
                            href="{{ route_url('language', ['type' => $video->type(), 'language' => Str::slug($lang['name']) . '-' . $lang['iso_639_1']]) }}">{{ $lang['name'] }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>
            </div>
        @endif
        @if (!empty($video->productionCountries))
            <div class="border-t py-2 px-4 border-primary-800">
                <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Countries') }}</p>
                <div class="text-primary-300 text-sm">
                    @foreach ($video->productionCountries as $country)
                        <a class="hover:text-accent-500"
                            href="{{ route_url('country', ['type' => $video->type(), 'country' => Str::slug($country['name']) . '-' . $country['iso_3166_1']]) }}">{{ $country['name'] }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>
            </div>
        @endif
        @if (!empty($video->productionCompanies))
            <div class="border-t py-2 px-4 border-primary-800">
                <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Companies') }}</p>
                <div class="text-primary-300 text-sm">
                    @foreach ($video->productionCompanies as $company)
                        <a class="hover:text-accent-500"
                            href="{{ route_url('company', ['type' => $video->type(), 'slug' => Str::slug($company['name']) . '-' . $company['id']]) }}">{{ $company['name'] }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>
            </div>
        @endif
        @if (!empty($video->networks))
            <div class="border-t py-2 px-4 border-primary-800">
                <p class="mb-1 uppercase text-primary-400 font-semibold">{{ __('Networks') }}</p>
                <div class="text-primary-300 text-sm">
                    @foreach ($video->networks as $network)
                        <a class="hover:text-accent-500"
                            href="{{ route_url('network', ['type' => $video->type(), 'slug' => Str::slug($network['name']) . '-' . $network['id']]) }}">{{ $network['name'] }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
