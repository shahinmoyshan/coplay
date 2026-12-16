<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $payload->pageTitle() }}</title>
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

<body class="bg-primary-900 group text-primary-50 font-sans relative w-full min-h-screen" x-data="embedManager(@js($payload->toPlayerConfig()))">

    @include('embed.parts.controls')
    @include('embed.parts.servers')
    @include('embed.parts.playlist')

    <!-- @Iframe: Render Embed from External Source -->
    <iframe class="absolute inset-0 w-full h-full" @load="isLoading = false" :src="frameUrl" frameborder="0"
        scrolling="yes" allowfullscreen></iframe>

    <script>
        function embedManager(cfg) {
            const usePersist = cfg.remember && typeof Alpine !== 'undefined' && typeof Alpine.$persist === 'function';

            return {
                isLoading: false,
                serverOpen: false,
                episodeOpen: false,
                frameUrl: '',
                isTv: cfg.isTv,
                links: cfg.links,
                seasons: cfg.seasons,
                episodes: cfg.episodes,
                season: cfg.isTv
                    ? (usePersist
                        ? Alpine.$persist(cfg.initialSeason).using(sessionStorage).as(`se_${cfg.mediaId}`)
                        : cfg.initialSeason)
                    : 0,
                episode: cfg.isTv
                    ? (usePersist
                        ? Alpine.$persist(cfg.initialEpisode).using(sessionStorage).as(`se_${cfg.initialSeason}_ep_${cfg.mediaId}`)
                        : cfg.initialEpisode)
                    : 0,
                video_poster: cfg.videoPoster,
                video_backdrop: cfg.videoBackdrop,
                default_play: cfg.defaultPlay,
                embed_url: cfg.embedUrl,
                serverId: usePersist
                    ? Alpine.$persist(cfg.initialServerId).using(sessionStorage).as(`server_${cfg.mediaId}`)
                    : cfg.initialServerId,
                remember: cfg.remember,
                title: cfg.title,
                year: cfg.year,
                nextEp: null,
                prevEp: null,
                init() {
                    this.autoPlay();
                },
                playVideo(link) {
                    if (!link) return;
                    this.isLoading = true;
                    this.serverId = link.id;
                    this.setFrameUrl(link.source);
                },
                setFrameUrl(url) {
                    this.frameUrl = (this.isTv && url.includes('/embed/') && url.includes('?play='))
                        ? `${url}&season=${this.season}&episode=${this.episode}`
                        : url;
                },
                switchServer(link) {
                    if (this.serverId !== link.id) {
                        this.playVideo(link);
                    }
                    this.serverOpen = false;
                },
                startCurrentFrame() {
                    const match = this.links.find((link) => link.id === this.serverId);
                    this.playVideo(match ?? this.default_play);
                },
                updateEpisodePaginator() {
                    this.nextEp = this.episodes.find((ep) => ep.episode_number === (this.episode + 1)) ?? null;
                    this.prevEp = this.episodes.find((ep) => ep.episode_number === (this.episode - 1)) ?? null;
                },
                switchEpisode(ep) {
                    if (this.episode !== ep.episode_number) {
                        this.links = ep.links;
                        this.episode = ep.episode_number;
                        this.default_play = this.links[0] ?? this.default_play;
                        this.startCurrentFrame();
                        this.updateEpisodePaginator();
                    }
                    this.episodeOpen = false;
                },
                autoPlay() {
                    if (this.isTv) {
                        const activeEp = this.episodes.find((ep) => ep.episode_number === this.episode) ?? this.episodes[0];
                        if (activeEp) {
                            this.episode = activeEp.episode_number;
                            this.links = activeEp.links;
                            this.default_play = this.links[0] ?? this.default_play;
                        }
                        this.updateEpisodePaginator();
                    }
                    this.startCurrentFrame();
                },
                switchSeason(se) {
                    if (this.season !== se.season_number) {
                        this.season = se.season_number;
                        this.isLoading = true;
                        window.location = `${this.embed_url}?season=${se.season_number}${this.remember ? '&remember=1' : ''}`;
                    }
                    this.episodeOpen = false;
                }
            };
        }
    </script>
</body>

</html>
