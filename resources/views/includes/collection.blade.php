@use('Spark\Support\Str')
@if (!empty($collection))
    @php
        $tabs = array_keys($collection);
    @endphp
    <section x-data="{ tabOpen: @js($tabs[0]) }">
        <div class="flex justify-center md:justify-start">
            @foreach ($tabs as $tab)
                <button x-on:click="tabOpen = @js($tab)"
                    :class="'border-b-4 text-lg font-semibold ml-4 first:ml-0 ' + (tabOpen === @js($tab) ?
                        'text-primary-50 border-accent-400' : 'text-primary-400 hover:text-primary-200 border-transparent')">{{ __(Str::headline($tab)) }}</button>
            @endforeach
        </div>
        @foreach ($collection as $tab => $videos)
            <div @unless ($loop->first) x-cloak @endunless x-show="tabOpen === @js($tab)" x-transition
                class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-5">
                @foreach ($videos as $video)
                    <x-video-card :$video />
                @endforeach
            </div>
        @endforeach
    </section>
@endif
