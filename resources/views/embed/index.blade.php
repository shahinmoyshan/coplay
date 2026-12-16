@php
    $isTv = isset($video->name) && !isset($video->title);
    $year = date('Y', strtotime(strval($video->release_date ?? $video->first_air_date)));
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Watch {{ $video->title ?? $video->name }} ({{ $year }}) Free Online in {{ cms('title') }}
    </title>
    <style>
        [x-cloak] {
            display: none !important;
        }

        :root {
            --color-accent-50: oklch(0.987 0.022 95.277);
            --color-accent-100: oklch(0.962 0.059 95.617);
            --color-accent-200: oklch(0.924 0.12 95.746);
            --color-accent-300: oklch(0.879 0.169 91.605);
            --color-accent-400: oklch(0.828 0.189 84.429);
            --color-accent-500: oklch(0.769 0.188 70.08);
            --color-accent-600: oklch(0.666 0.179 58.318);
            --color-accent-700: oklch(0.555 0.163 48.998);
            --color-accent-800: oklch(0.473 0.137 46.201);
            --color-accent-900: oklch(0.414 0.112 45.904);
            --color-accent-950: oklch(0.279 0.077 45.635);
            --color-primary-50: oklch(0.985 0.002 247.839);
            --color-primary-100: oklch(0.967 0.003 264.542);
            --color-primary-200: oklch(0.928 0.006 264.531);
            --color-primary-300: oklch(0.872 0.01 258.338);
            --color-primary-400: oklch(0.707 0.022 261.325);
            --color-primary-500: oklch(0.551 0.027 264.364);
            --color-primary-600: oklch(0.446 0.03 256.802);
            --color-primary-700: oklch(0.373 0.034 259.733);
            --color-primary-800: oklch(0.278 0.033 256.848);
            --color-primary-900: oklch(0.21 0.034 264.665);
            --color-primary-950: oklch(0.13 0.028 261.692);
            --font-primary: ui-sans-serif;
        }
    </style>
    @vite(['app.css', 'app.js'])
</head>

<body class="bg-primary-900 group text-primary-50 font-sans relative w-full min-h-screen" x-data="embedManager()">

    @include('embed.parts.controls')
    @include('embed.parts.servers')
    @include('embed.parts.playlist')

    <!-- @Iframe: Render Embed from External Source -->
    <iframe class="absolute inset-0 w-full h-full" @load="isLoading = false" :src="frameUrl" frameborder="0"
        scrolling="yes" allowfullscreen></iframe>

    <script>
        function embedManager() {
            return {
                isLoading: false,
                serverOpen: false,
                episodeOpen: false,
                frameUrl: '',
                isTv: {!! $isTv ? 'true' : 'false' !!},
                links: {!! json_encode($video->links) !!},
                seasons: {!! $isTv ? json_encode($video->seasons) : '[]' !!},
                episodes: {!! $isTv ? json_encode($video->episodes) : '[]' !!},
                season: {!! $isTv
                    ? (request()->query('remember') == 1
                        ? "Alpine.\$persist({$video->season}).using(sessionStorage).as(\"se_{$video->id}\")"
                        : $video->season)
                    : '0' !!},
                episode: {!! $isTv
                    ? (request()->query('remember') == 1
                        ? "Alpine.\$persist({$video->episode}).using(sessionStorage).as(\"se_{$video->season}_ep_{$video->id}\")"
                        : $video->episode)
                    : '0' !!},
                video_poster: '{!! $video->poster_path !!}',
                video_backdrop: '{!! $video->backdrop_path !!}',
                default_play: {!! json_encode($video->links[0]) !!},
                embed_url: '{!! route_url('embed', ['type' => $isTv ? 'tv' : 'movie', 'id' => $video->id]) !!}',
                serverId: {!! request()->query('remember') == 1
                    ? 'Alpine.$persist("' . $video->links[0]['id'] . '").using(sessionStorage).as("server_' . $video->id . '")'
                    : '"' . $video->links[0]['id'] . '"' !!},
                remember: {!! request()->query('remember') == 1 ? 'true' : 'false' !!},
                title: {!! json_encode($video->title ?? $video->name) !!},
                year: "{!! $year !!}",
                nextEp: null,
                prevEp: null,
                init() {
                    this.autoPlay();
                },
                playVideo(link) {
                    this.isLoading = true, this.serverId = link.id, this.setFrameUrl(link.source)
                },
                setFrameUrl(url) {
                    this.frameUrl = (this.isTv && url.includes("/embed/") && url.includes("?play=") ? (url + "&season=" +
                        this.season + "&episode=" + this.episode) : url)
                },
                switchServer(link) {
                    (this.serverId != link.id && (this.playVideo(link))),
                    this.serverOpen = false;
                },
                startCurrentFrame() {
                    this.playVideo(this.links.filter((link) => link.id == this.serverId)[0] ?? this.default_play)
                },
                updateEpisodePaginator() {
                    this.nextEp = this.episodes.filter((ep) => ep.episode_number == (this.episode + 1))[0] ?? null,
                        this.prevEp = this.episodes.filter((ep) => ep.episode_number == (this.episode - 1))[0] ?? null
                },
                switchEpisode(ep) {
                    (this.episode != ep.episode_number && (this.links = ep.links, this.episode = ep.episode_number, this
                        .default_play = this.links[0], this.startCurrentFrame(), this.updateEpisodePaginator())),
                    this.episodeOpen = false
                },
                autoPlay() {
                    (this.isTv && (this.links = this.episodes.filter((ep) => ep.episode_number == this.episode)[0].links,
                        this.default_play = this.links[0])),
                    (this.isTv && this.updateEpisodePaginator()),
                    this.startCurrentFrame()
                },
                switchSeason(se) {
                    (this.season != se.season_number && (this.season = se.season_number, this.isLoading = true, (window
                        .location = this.embed_url + "?season=" + se.season_number + (this.remember ?
                            "&remember=1" : "")))),
                    this.episodeOpen = false
                }
            }
        };
    </script>
</body>

</html>
