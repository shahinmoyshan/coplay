@section('title', $video->pageTitle())

@share(['video' => $video, 'similar' => $similar])

@extends('layout.master')

@section('content')
    <main x-data="videoInfo()" key="video-{{ $video->id() }}">
        @include('includes.video.player')

        <div :class="!isPlaying && 'md:-mt-12.5'" class="container relative z-30 rounded-xl bg-primary-900">
            <div class="flex flex-col md:flex-row py-5" :class="!isPlaying && 'md:px-1'">
                @include('includes.video.sidebar')
                @include('includes.video.info')
            </div>
        </div>
    </main>
@stop
