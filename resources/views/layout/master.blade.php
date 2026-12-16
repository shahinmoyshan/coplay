@unless (is_fire_js())
    <!DOCTYPE html>
    <html lang="{{ config('lang') }}">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title')</title>
        <link rel="icon" type="image/x-icon" href="{{ url('favicon.ico') }}">
        <!-- Swiper Css customization -->
        <style>
            :root {
                --swiper-theme-color: var(--color-accent-600) !important;
                --swiper-navigation-size: 36px !important;
                --swiper-navigation-sides-offset: 14px !important;
                --swiper-pagination-bullet-size: 10px !important;
                --swiper-pagination-bottom: 12px !important;
            }

            .loader {
                width: 45px;
                aspect-ratio: 1;
                --c1: linear-gradient(90deg, #0000 calc(100%/3), var(--color-accent-400) 0 calc(2*100%/3), #0000 0);
                --c2: linear-gradient(0deg, #0000 calc(100%/3), var(--color-accent-400) 0 calc(2*100%/3), #0000 0);
                background: var(--c1), var(--c2), var(--c1), var(--c2);
                background-size: 300% 4px, 4px 300%;
                background-repeat: no-repeat;
                animation: l3 1s infinite linear;
            }

            @keyframes l3 {
                0% {
                    background-position: 50% 0, 100% 100%, 0 100%, 0 0
                }

                25% {
                    background-position: 0 0, 100% 50%, 0 100%, 0 0
                }

                50% {
                    background-position: 0 0, 100% 0, 50% 100%, 0 0
                }

                75% {
                    background-position: 0 0, 100% 0, 100% 100%, 0 50%
                }

                75.01% {
                    background-position: 100% 0, 100% 0, 100% 100%, 0 50%
                }

                100% {
                    background-position: 50% 0, 100% 0, 100% 100%, 0 100%
                }
            }

            #preloader {
                position: fixed;
                inset: 0;
                width: 100%;
                height: 100%;
                background: var(--color-primary-950);
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
            }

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
        <script>
            window.addEventListener('load', () => {
                const preloader = document.getElementById('preloader');
                preloader && preloader.remove()
            });
        </script>
        @vite(['app.css', 'app.js'])
    </head>

    <body class="bg-primary-950 text-primary-50 font-sans" x-data="{ mobileMenuOpen: false }">
        <div id="preloader">
            <div class="loader"></div>
        </div>

        @include('layout.header')

        <div id="app">
        @endunless

        <div>
            @yield('content')
        </div>

        @unless (is_fire_js())
        </div>

        @include('layout.footer')
    </body>

    </html>
@endunless
