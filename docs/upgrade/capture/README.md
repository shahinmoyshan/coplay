# Reproducing the pre-upgrade screenshots

This is a documentation capture utility for step 01, not the application's future
test scaffolding. It renders existing controllers, the existing TMDB client,
presentation classes and Blade templates using the installed TinyCore 3.3.37.
It does not edit application/vendor sources or use the normal bootstrap.

## Render local responses

From the project root, using the already installed PHP dependencies and existing
Vite build:

```sh
php docs/upgrade/capture/render.php home
php docs/upgrade/capture/render.php movie-detail
php docs/upgrade/capture/render.php embed-tv
```

Available names are the keys in `$paths` in [render.php](render.php). Each process
writes HTML (or Fireline JSON) and request/response metadata to `.generated/`.
This ignored directory also contains isolated SQLite caches and compiled Blade
views. Nothing is written to the application's normal storage. The helper:

- Defines an environment whitelist before loading Composer, and creates the
  framework in its existing CLI testing mode, which skips environment-file loading.
- Aliases the HTTP request class before the real class is loaded. Every TMDB
  endpoint maps to a local JSON fixture; an unmapped request throws. No network
  request or authentication credential is needed.
- Uses real `HttpResponse` objects and the unchanged TMDB error checks. The
  framework's existing early-response exception preserves the actual 404 body.
- Freezes controller/embed `time()` at `2026-12-11T12:00:00Z` for eligibility and
  search filtering. General date-formatting helpers are unchanged; relative labels
  elsewhere still use capture-time PHP dates. All captures were made on that day.
- Uses the configured gray/amber theme and all three feature flags set true.
- Forces existing built Vite assets, avoiding development-server discovery.
- Replaces callback encryption with the literal `fixture-callback-not-playable`.
  Callback generation/order remains visible, but cryptography and callback
  redirects are deliberately not exercised. No encryption key is supplied.

The helper invokes handlers directly, so these captures do not test middleware,
CSRF, router dispatch, deployed cache behavior, live TMDB, or real playback.
Missing-field/malformed-response fixtures remain future failure-policy inputs;
the helper does not make legacy templates tolerant of them.

## Use the Flint VPS browser

Choose the running project preview origin supplied by Flint. `browser_route`
reads workspace-relative files. Register routes in this order (later matching
routes take priority):

1. Pattern `**/*`, resource type `document`, body file
   `docs/upgrade/capture/player.html`, content type `text/html`. This is the
   default for unmatched documents, including external and nested player frames.
2. Exact preview origin + each scenario's route, body file
   `docs/upgrade/capture/.generated/{scenario}.html`, content type `text/html`,
   with the status from its metadata. These explicit routes override the stub.
3. Pattern `**/*`, resource type `image`, body file
   `docs/upgrade/capture/image.svg`, content type `image/svg+xml`. The initial
   catalog captures used the equivalent TMDB-image-host rule; detail captures
   also substitute YouTube thumbnails. Artwork is a fixed 600×900 placeholder,
   so comparisons must reuse it rather than compare intrinsic image dimensions
   with real posters, backdrops or stills.
4. Pattern `**/search`, body file for `search`, `search-empty` or `search-error`,
   content type `text/html`, status 200. The existing browser still submits its
   POST and inserts the fragment; no invented dropdown markup is supplied.
5. For the navigation comparison only, register `**/watchlist` separately for
   `xhr` and `fetch`, with `watchlist-fireline.json` and `application/json`.
   Leave the document response mapped to `watchlist.html`.

Use 1440×900 and 390×844, CSS pixel screenshots, device scale 1. The mobile size
is a viewport resize of desktop Chromium, not touch-device emulation. Await
Alpine initialization, Swiper initialization/dynamic styles and image decoding.
Allow two seconds for slider lazy loaders, then stop autoplay and call
`slideToLoop(0, 0)` on each Swiper. Load lazy images before full-page screenshots,
wait for transitions to settle, and scroll to the top. Do not remove UI elements
or change CSS to hide application defects.

Capture full pages except embed overlays/fallback and the mobile menu, which use
the viewport. The [matrix](../screenshots/README.md) names the final PNGs.

## Interactions

- TV details: click the `Seasons` button before capturing.
- Search: fill `input[x-ref=search]` with `Harbor`, `Nothing` or `Unavailable`;
  wait for the expected dropdown content after its 500ms debounce.
- Watchlist: seed only `_x_watchlater` with the two synthetic entries below before
  navigating, or `[]` for the empty state. Keep the default All filter.
- Mobile menu: click `header button` on home.
- Embed overlays: at mobile width, focus the actual Episode List / Switch Server
  button and press Enter. The title overlay intercepted the mobile pointer click.
  For desktop captures, open at mobile width first, then resize to 1440×900. In
  the stubbed iframe environment, desktop hover did not expose the controls.
  This preserves component state and layout without injecting alternate markup.
- Fireline: start at home, remember the original document and header objects,
  click the header Watchlist link, then compare counts, identity and title with
  a direct load. See [observations.json](observations.json) for the actual result.

```json
[
  {"title":"Harbor","id":900001,"type":"movie","poster":"/fixture-movie-1.jpg"},
  {"title":"Northern Signals","id":900101,"type":"tv","poster":"/fixture-tv-1.jpg"}
]
```

The browser was closed after capture to discard mocks and synthetic storage.
No fixtures or stubs were installed in the running application's routes.
