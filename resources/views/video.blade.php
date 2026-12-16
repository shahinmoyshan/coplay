@php
    $isTv = isset($video->name) && !isset($video->title);
    $title = $isTv ? $video->name : $video->title;

    $title = "Watch $title Free Online in " . cms('title');

    $original_title = $isTv ? $video->original_name : $video->original_title;

    $releaseDateString = $isTv ? $video->first_air_date ?? null : $video->release_date ?? null;

    $isInFuture = strtotime($releaseDateString) > time();

    $runtime =
        $isTv && !empty($video->episode_run_time)
            ? array_sum($video->episode_run_time) / count($video->episode_run_time)
            : $video->runtime ?? null;

    if ($isTv) {
        $seasons = collect($video->seasons)
            ->filter(
                fn($se) => ($se['season_number'] ?? 0) > 0 &&
                    isset($se['air_date']) &&
                    strtotime($se['air_date']) <= time(),
            )
            ->all();

        if (!empty($seasons)) {
            $video->number_of_seasons = max(array_column($seasons, 'season_number'));
            unset($seasons);
        }
    }

    $this->share('isTv', $isTv);
    $this->share('video', $video);
    $this->share('similar', $similar);
    $this->share('title', $title);
    $this->share('original_title', $original_title);
    $this->share('runtime', $runtime);
    $this->share('releaseDateString', $releaseDateString);
    $this->share('isInFuture', $isInFuture);
@endphp

@section('title', $title)

@extends('layout.master')

@section('content')
    <main x-data="videoInfo()" key="video-{{ $video->id }}">

        @include('includes.video.player')

        <div :class="!isPlaying && 'md:-mt-12.5'" class="container relative z-30 rounded-xl bg-primary-900">
            <div class="flex flex-col md:flex-row py-5" :class="!isPlaying && 'md:px-1'">
                @include('includes.video.sidebar')
                @include('includes.video.info')
            </div>
        </div>

    </main>
@stop
