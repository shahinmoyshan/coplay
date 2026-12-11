# Coplay baseline screenshots

Status: **captured and visually reviewed**, 2026-12-11. This directory contains
**39 PNGs** from the Flint VPS browser: 19 states at desktop 1440×900 and mobile
390×844, plus the mobile menu. Screenshots use CSS pixels at device scale 1.
The mobile captures resize desktop Chromium; they do not emulate touch hardware.

[manifest.json](manifest.json) records filenames, routes, state, capture timestamp,
viewport and image dimensions, source commit, browser, build-asset hashes, fixture
inputs, feature flags, substitutions and SHA-256 checksums. Full-page captures
include content below the fold. Embed overlays/fallback and the mobile menu use
the viewport. Each image was visually reviewed, including contact-sheet review
and individual inspection of corrected captures. Final captures have no horizontal
overflow or visibly broken images. Hidden, unset image elements remain in detail
and TV embed markup and are counted separately in the manifest.

## Capture matrix

Every desktop/mobile link below points to a saved image. All data-bearing pages
use the synthetic TMDB fixtures through the unchanged legacy PHP/Blade sources.
The same list fixture is reused across catalog sections; this freezes structure
and ordering rather than real-world trending content.

| State | Route / selected state | Desktop | Mobile |
| --- | --- | --- | --- |
| Home | `/`, first hero slide, Trending Movie tab | [PNG](home-desktop.png) | [PNG](home-mobile.png) |
| Movie catalog | `/movie`, Popular and Top Rated | [PNG](movies-desktop.png) | [PNG](movies-mobile.png) |
| TV catalog | `/tv`, Airing Today and Top Rated | [PNG](tv-desktop.png) | [PNG](tv-mobile.png) |
| Movie details | `/movie/harbor-900001`, Details tab | [PNG](movie-detail-desktop.png) | [PNG](movie-detail-mobile.png) |
| TV details | `/tv/northern-signals-900101`, Seasons tab | [PNG](tv-detail-desktop.png) | [PNG](tv-detail-mobile.png) |
| Discovery | `/movie/genre/drama-18?page=2`, pagination | [PNG](discovery-desktop.png) | [PNG](discovery-mobile.png) |
| Empty discovery | `/movie/genre/empty-999`, successful empty list | [PNG](discovery-empty-desktop.png) | [PNG](discovery-empty-mobile.png) |
| Person | `/people/alex-example-900201`, Movie tab | [PNG](person-desktop.png) | [PNG](person-mobile.png) |
| Search | `/`, header keyword `Harbor`, ranked results | [PNG](search-desktop.png) | [PNG](search-mobile.png) |
| Empty search | `/`, keyword `Nothing` | [PNG](search-empty-desktop.png) | [PNG](search-empty-mobile.png) |
| Failed search | `/`, keyword `Unavailable`, upstream 503 | [PNG](search-error-desktop.png) | [PNG](search-error-mobile.png) |
| Watchlist | `/watchlist`, two synthetic entries, All filter | [PNG](watchlist-desktop.png) | [PNG](watchlist-mobile.png) |
| Empty watchlist | `/watchlist`, empty `_x_watchlater` array | [PNG](watchlist-empty-desktop.png) | [PNG](watchlist-empty-mobile.png) |
| API guide | `/api`, movie demo with inert iframe | [PNG](api-desktop.png) | [PNG](api-mobile.png) |
| TV embed | `/embed/tv/900101?season=1&episode=2`, episode list open | [PNG](embed-tv-desktop.png) | [PNG](embed-tv-mobile.png) |
| Embed servers | `/embed/movie/900001`, server list open | [PNG](embed-servers-desktop.png) | [PNG](embed-servers-mobile.png) |
| Embed fallback | `/embed/movie/999998`, upstream 503 | [PNG](embed-fallback-desktop.png) | [PNG](embed-fallback-mobile.png) |
| Not found | `/movie/missing-999999`, upstream 404 | [PNG](not-found-desktop.png) | [PNG](not-found-mobile.png) |
| Misclassified upstream failure | `/movie/unavailable-999998`, upstream 503 becomes 404 | [PNG](upstream-detail-desktop.png) | [PNG](upstream-detail-mobile.png) |
| Mobile menu | `/`, fullscreen menu open | — | [PNG](mobile-menu-mobile.png) |

## Reproduction and evidence limits

Use the [capture helper and browser procedure](../capture/README.md). It renders
existing sources with local TMDB responses and serves those HTML/JSON bodies via
`browser_route`; it does not install mock routes in the application. Native
handler behavior, frontend markup, styles and interaction are retained. Router
and middleware dispatch, live cache/upstream behavior, cryptography and actual
playback are outside this capture's evidence. All flags are true; disabled-flag
contracts come from source inspection, not these screenshots.

External artwork uses the local SVG placeholder; player documents use a neutral
local stub. Relative-date helpers use the capture date, while eligibility/search
filtering uses the fixture clock. Initial preview captures with broken remote
images and an unsettled hero were replaced. Desktop embed panels were opened at
mobile width with keyboard activation, then resized; see the interaction limits
below. No application CSS or markup was patched to improve the screenshots.

## Observations for the later migration

- Search visibly orders `Harbor`, `Beyond Harbor`, `Harbor Lights`, matching the
  documented pre-fix ranking. Empty search and caught upstream failure remain
  HTTP 200 fragments with their legacy messages.
- Both a real upstream 404 and upstream 503 render the branded detail 404 page.
  An embed upstream 503 renders `Video Unavailable` with HTTP 200.
- Episode selection shows seasons 2 then 1, episodes 2 then 1, selected S1 E2.
  Server selection starts with VidNest 4k and retains the configured order.
- The ordinary/Fireline watchlist comparison retains exactly one header, footer
  and `#app`. Fireline retains the original document/header and updates content.
  **The title does not update:** the helper emits an empty title, whereas a full
  load displays `Watchlist: CoPlay -`. This is a recorded baseline discrepancy.
- TV embed's hidden next-episode bindings raise three Alpine null-property errors
  at the last eligible episode. At 390px the title overlay intercepted an Episode
  List pointer click; focus plus Enter opened the existing control. Desktop hover
  over the stubbed iframe did not expose the controls, so the panels were opened
  at mobile width before resizing. The desktop panel captures demonstrate layout,
  not successful desktop hover interaction.

Structured evidence is in [observations.json](../capture/observations.json).
These findings are recorded without adding unapproved application fixes to step 01.
The original shell connectivity limitation was resolved by using the VPS browser
connector; it is no longer a blocker. The browser was closed after capture.
