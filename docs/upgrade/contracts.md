# Coplay behavior contracts before the framework upgrade

Recorded on 2026-12-11 against commit `380d290aac85b1286dbc57db05a6bb18156766c9`.
The installed and locked baseline is TinyCore **3.3.37** and Fireline JS **1.1.0**.
This document describes existing application code, not the future framework API.
No application behavior or feature configuration was changed for this record.

Evidence combines source inspection, an isolated Collection probe, and fixture
rendering of the unchanged controllers, TMDB client, presentation classes and
Blade views. **39 desktop/mobile PNGs** were saved and visually reviewed using
the Flint VPS browser on 2026-12-11. The [capture record](screenshots/README.md)
and [manifest](screenshots/manifest.json) identify every state, input and image.
Browser responses use locally rendered fixture bodies, local placeholder images
and inert player frames; they do not establish live upstream, middleware or
callback behavior. The documentation-only renderer never loads the normal
bootstrap or environment files. No application implementation was upgraded here.

## Routes and response representations

All **13 declarations** in [routes/web.php](../../routes/web.php) appear below, in
registration order. `type` is conventionally `movie` or `tv`; these routes do not
declare a regex or enum constraint. `slug?` is optional. An absent slug selects a
catalog; a supplied slug selects details. The root has **no explicit route name**.

Representation **F** means a normal request receives a full HTML document; an old
Fireline request receives JSON `{ "html": "<div>…</div>", "title": "…" }` with
no-cache headers. Detection requires all three: AJAX (`X-Requested-With:
XMLHttpRequest`), acceptance of `application/json`, and a truthy `X-Fireline-Agent`
header. The master layout omits the document shell, header, footer and `#app` wrapper
for that request. The normal document contains one `#app` navigation target.
JSON acceptance alone does not select this representation.

The fixture-rendered F envelope currently has an **empty `title`**: the installed
Blade engine resets its sections before `fireline()` calls `yieldSection('title')`.
In the browser, home → watchlist navigation keeps the home title even though its
content changes. A direct watchlist load has title `Watchlist: CoPlay -`. Both
paths have one header, footer and `#app`; navigation retains the original document
and header. This is an observed discrepancy for the later layout/protocol steps,
not a claim that title updating already works.

Successful controller responses default to HTTP 200. This table describes the
application handler; middleware/errors can prevent it from running.

| Method | Path | Explicit name | Handler / view | Parameters and inputs | Representation / feature gates |
| --- | --- | --- | --- | --- | --- |
| GET | `/` | none | `HomeController::index` / `videos` | None | F; no feature gate |
| GET | `/{type}/genre/{slug}` | `genre` | `ExploreController::genre` / `explore` | `type`; slug ending in genre ID; query `page`, default 1 | F; no gate |
| GET | `/{type}/language/{language}` | `language` | `ExploreController::language` / `explore` | `type`; language-name/code slug; `page=1` default | F; no gate; English omission recorded below |
| GET | `/{type}/country/{country}` | `country` | `ExploreController::country` / `explore` | `type`; country-name/code slug; `page=1` default | F; no gate; US omission recorded below |
| GET | `/{type}/company/{slug}` | `company` | `ExploreController::company` / `explore` | `type`; slug ending in company ID; `page=1` default | F; no gate |
| GET | `/{type}/network/{slug}` | `network` | `ExploreController::network` / `explore` | `type`; slug ending in network ID; `page=1` default | F; no gate, even for `type=movie` |
| GET | `/people/{slug}` | `people` | `ExploreController::people` / `people` | Slug ending in person ID | F; no gate |
| GET | `/movie/{slug?}` | `movie` | `HomeController::movie` / `videos` or `video` | Optional slug ending in movie ID | F; no gate; detail lookup exceptions/empty result become 404 |
| GET | `/tv/{slug?}` | `tv` | `HomeController::tv` / `videos` or `video` | Optional slug ending in TV ID | F; no gate; detail lookup exceptions/empty result become 404 |
| GET (helper default) | `/watchlist` | `watchlist` | `Route::fireline` / `watchlater` | No server-side list input; browser storage supplies items | F; no gate |
| GET | `/api` | `api` | `HomeController::api` / `api` | No handler inputs; browser demo selects type, TMDB ID, season and episode | F; `cms.features.api` must be strictly `true`, otherwise 404; this is an HTML API guide, not a JSON catalog |
| POST | `/search` | `search` | `HomeController::search` / `search` | Request `keyword`, default empty; UI posts JSON `{keyword: string}` | HTML fragment, empty body, or plain error message; never an F envelope; no feature gate |
| GET | `/embed/{type}/{id}` | `embed` | `HomeController::embed` → `EmbedDispatcher` | `type`, integer TMDB `id`; query `season`, `episode`, `play`, `remember`; `related` is emitted but unused | Standalone HTML player/fallback or callback redirect; feature/origin behavior below |

`Router::fireline()` leaves the method unset and `Router::add()` defaults it to
GET. The installed router maps HEAD to GET; there are no separate HEAD routes.
No application authentication middleware or route-level permission gates exist.
Global `csrf` middleware is queued by `bootstrap/app.php`; its `/api/*` and
`/webhook/*` exceptions do **not** exempt `/search`. Invalid CSRF requests fail
before search (the framework documents 403). The current Axios client relies on
the framework's cookie/header flow. Do not remove that boundary during migration.

Sources: [HomeController](../../app/Http/Controllers/HomeController.php),
[ExploreController](../../app/Http/Controllers/ExploreController.php),
[master layout](../../resources/views/layout/master.blade.php), and installed
`vendor/tinymvc/tinycore/src/{Foundation/helpers.php,Http/Request.php,Http/Routing/Router.php}`.

## URL, discovery and people contracts

- Media links use `/movie/{Str::slug(title)}-{id}` or
  `/tv/{Str::slug(name)}-{id}`. Controllers extract everything after the final
  hyphen. Browser watchlist links deliberately use `/movie/-{id}` or `/tv/-{id}`
  (rendered as relative `movie/-{id}` / `tv/-{id}` on `/watchlist`). Preserve these.
- Person links slugify `(original_name ?? name) + '-' + id`; the controller uses
  the final ID. Genre/company/network links use a name slug followed by the ID.
  Filter headings derive the human-readable part before the final hyphen.
- Discovery calls `/discover/{type}` with `with_genres`,
  `with_original_language`, `with_origin_country`, `with_companies` or
  `with_networks`, respectively, plus the query `page`. English (`en`, compared
  case-insensitively) and US (`us`, compared case-insensitively) currently become
  **null filters**; other suffix values are passed through with their casing.
- The controller forwards `page` without application-level bounds validation.
  Pagination uses 20 items per page and caps total results at 10,000. It renders
  Prev/Next links above and below the grid when links exist. Empty discovery has
  a heading and no cards, with no dedicated empty-state text.
- People request `person/{id}?append_to_response=combined_credits`. Only cast
  credits are split into `movie`, then `tv-series` tabs, retaining upstream order;
  crew credits are not added to filmography. Movie and TV genres are mapped
  separately. Profile, birthday, birthplace, biography and aliases appear above.
  Biographies of at least 50 words get a disclosure; its current Read more/Read
  less labels are inverted. This is an observation, not an approved fix here.

## Catalog content and visual order

| Page | Data requests / ordered collection keys | Display order |
| --- | --- | --- |
| Home | Movie genres, movie daily trending, people daily trending, TV genres, TV daily trending | Hero slider; introduction; `trending-movie` then `trending-tv-series` tabs; Popular People carousel |
| Movie catalog | Movie genres; `/movie/popular`, `/movie/now_playing`, `/movie/top_rated` | Introduction; `popular`, `now-playing` tabs; separate Top Rated list |
| TV catalog | TV genres; `/tv/airing_today`, `/tv/popular`, `/tv/on_the_air`, `/tv/top_rated` | Introduction; `airing-today`, `popular`, `this-week` tabs; separate Top Rated list |
| Media details | Genres; `/{type}/{id}` with `videos,images,credits`; `/{type}/{id}/recommendations` | Player/backdrop; poster/sidebar and Details, Seasons (TV), Clips, People tabs; recommendations labeled as similar |

The first collection tab is selected on initialization. Catalog entries otherwise
retain TMDB order. Top-rated data is removed from the tab collection using `cut`.
The people section is labeled **Popular People** although its source is trending.
Poster grids have 2/3/4/5 columns at base/sm/md/lg breakpoints; Top Rated is one
column, then two from md. Default CMS colors are gray (primary) and amber (accent).
The header is fixed, height 56px/64px at base/md; desktop navigation becomes a
fullscreen menu on mobile. Brand text is hidden below md.

### Slider ordering: preserve the actual baseline, flag the discrepancy

The controller takes the first 10 movies, followed by the first 10 TV items,
adds `time = strtotime(release_date ?? first_air_date)`, then calls:

```php
->sortBy(['time' => 'desc'])
->sortBy(['vote_count' => 'desc'])
->sortBy(['vote_average' => 'desc'])
->slice(0, 10)
->except(['time'])
```

In installed TinyCore 3.3.37, `sortByMany()` iterates the array **values**, so these
calls compare the nonexistent property `desc`, not the named fields. Stable
comparisons leave input order intact. An isolated probe with IDs 1, 2, 3 and
deliberately different dates/counts/scores returned **1, 2, 3**, not a ranking.
Consequently, with at least 10 movies the hero contains those first 10 movies;
TV fills available slots only if fewer movies exist. `except(['time'])` removes
outer collection keys, not the nested `time` field. Both quirks must remain
visible to reviewers; fixing the intended sort is a separate decision.

The hero uses one looping fade/parallax slide, 3-second autoplay, pauses on hover,
and is 40vh tall on mobile / 50vh from md. Descriptions and navigation buttons
are hidden below md. Freeze the first slide for visual comparisons.

## Search input, filtering, ranking and interaction

Source: `HomeController::search`, `layout/header`, `search` and `components/ajax-card`.

1. Trim `keyword`; fewer than two **bytes** returns an empty body with default 200.
   A trailing four-digit sequence is stripped and used as a year bonus, even
   without preceding whitespace. Length is not checked again, so `2020` searches
   an empty string. There is no explicit input type/maximum length validation.
2. Request `/search/multi` with `query` only. The year is not sent to TMDB.
3. Keep results whose release/first-air timestamp is not in the future and whose
   `vote_count > 0`. No explicit media-type filter exists; typical people are
   excluded by missing vote counts. Missing/unparseable dates can pass because
   `strtotime` returns false.
4. Score: +1000 for the requested year; +500 for equal slugified title/name;
   +250 when `stripos(title/name, keyword)` is truthy; +numeric `popularity`;
   +10 for each nonempty `poster_path`, `backdrop_path`, `overview`, `genre_ids`,
   `origin_country`, `original_language` (maximum completeness bonus 60).
5. Sort descending by total priority, retain input order for ties, reindex.
   There is **no second explicit popularity sort**, despite the docblock.
6. Render escaped title/year/type and poster links as HTML in a scrollable box
   capped at 65vh. No matches renders `No Result for "{keyword}"`, using the
   year-stripped keyword. A caught `TmdbClientException` returns the literal
   `Internal Server Error, Please Try again later.` with default **200**, not a
   JSON error or explicit 500. Other exceptions are not caught by this handler.

The header sends Axios POST after a 500ms input debounce; inserts response HTML
into the result container; `/` focuses search; Escape, Shift+Tab and click-away
close it. Up/down wraps focus. Alphanumeric/backspace in options returns focus to
the field. Selecting a result closes the dropdown. There is no cancellation,
request sequence guard, or promise rejection handler; stale responses can replace
newer results and a rejected request can leave the loading indicator active.

For `search-multi.json`, keyword `Harbor` produces IDs `900001, 900003, 900002`
with scores `570, 340, 80`; `Harbor 2020` produces
`900003, 900002, 900001` with scores `1340, 1080, 570`. The person, future release,
and zero-vote result are excluded. See the fixture README for the frozen clock.

## Watchlist and browser persistence

Sources: [video view](../../resources/views/video.blade.php),
[watchlist view](../../resources/views/watchlater.blade.php),
[card](../../resources/views/includes/alpine-card.blade.php), and installed
`node_modules/@alpinejs/persist/src/index.js`.

The property `watchlater: $persist([])` (also `Alpine.$persist([])`) uses
**localStorage key `_x_watchlater`**, derived from Alpine's `_x_` prefix. Its value
is JSON, with no schema/version wrapper:

```json
[
  {"title":"Harbor Lights","id":900001,"type":"movie","poster":"/fixture-movie-1.jpg"},
  {"title":"Northern Signals","id":900101,"type":"tv","poster":"/fixture-tv-1.jpg"}
]
```

Add prepends (`unshift`) to the list. Removal compares numeric ID only with strict
inequality; membership is true only when exactly one matching ID exists. Movie/TV
IDs are not distinguished by membership/removal. Preserve existing stored data
when later fixing identity handling. `poster` is a relative TMDB path; a missing
poster is currently interpolated into an empty string. Filters are All/Movie/Tv
Series, `Clear All` assigns `[]`, and the empty state says `Watchlist is Empty`.
Items are not fetched from the server and no account is required.

Fireline intercepts links; progress starts on `fireStart`, ends on `fireEnd` or
`fireError`; successful navigation scrolls to the top. A fireError replaces
content with a retry/back UI. The entrypoint registers persist/focus/fireline and
calls Alpine.start once; Swiper loads lazily and is destroyed by its component.

## Embed URLs, selection, callbacks and feature gates

Sources: [dispatcher](../../app/Lib/Embed/EmbedDispatcher.php),
[embed builder](../../app/Lib/Embed/Embed.php),
[configurator](../../app/Lib/Embed/Includes/EmbedConfiguratorFromTmdb.php),
[crawler](../../app/Lib/Embed/Includes/EmbedCrawler.php),
[provider definitions](../../config/embeds.php), and
[player view](../../resources/views/embed/index.blade.php).

`cms.features.api`, `auto_embed` and `auto_embed_update` are all declared true;
feature checks require the boolean `true`, not a truthy string. API controls the
guide route, menu item and share embed markup. The origin check is counterintuitive:
when API is **true**, `Sec-Fetch-Site: cross-site` causes 404; when false, that
check is skipped. Header lookup normalizes the code's `http-sec-fetch-site` name.
The embed route itself is not disabled by API=false. `auto_embed=false` removes
generated links and ordinarily produces fallback. `auto_embed_update` has no
application usage beyond configuration. These are existing rules, not proposed
security changes.

| Input / persisted key | Current meaning |
| --- | --- |
| `season` | TV season override; otherwise greatest eligible aired season number |
| `episode` | TV episode override; otherwise first episode after reversing eligible input order |
| `play` | Trimmed encrypted callback string; if nonempty, resolve before normal movie/TV link selection |
| `remember=1` | Enable sessionStorage season/episode/server preferences in embed view |
| `related=1` | Included in detail player URLs; not consumed by application handlers/views |
| `se_{tmdbId}` | sessionStorage selected season (also persisted by the detail player) |
| `se_{season}_ep_{tmdbId}` | sessionStorage selected episode; key uses server-rendered season |
| `server_{tmdbId}` | sessionStorage selected provider ID |

Example URL shapes: `/embed/movie/900001`,
`/embed/tv/900101?season=1&episode=2`, and detail-player
`/embed/tv/900101?related=1&remember=1&season=1`.

The dispatcher fetches `external_ids,alternative_titles` with media details.
Movie IMDb ID comes from `imdb_id`, otherwise `external_ids.imdb_id`; title/name
determines media type. An initial TMDB client exception renders the standalone
`Video Unavailable` fallback. No explicit error status is set. With no generated
links, no usable seasons/episodes, or a season request exception, it also falls
back. A configured fallback server redirects; the dispatcher creates fallback
without a server. Other exception types can escape.

TV selection preserves these details:

- Season number must be positive, air date present, and already aired; specials,
  undated and future seasons are excluded. Select max eligible season by default,
  then reverse season order for display. Explicit season is not checked against
  the eligible list before its endpoint is requested.
- The episode cap comes from `last_episode_to_air.episode_number`, otherwise
  `next_episode_to_air.episode_number`; it applies even to an older selected season.
  Episodes require positive season/episode numbers and an aired or null/missing
  air date. Then remove episodes above that cap and those without links.
- Reverse eligible episode order; default to its first item. An unknown explicit
  episode produces no selected links and fallback. Server switching retains the
  episode; episode switching prefers the current provider and falls back to the
  first link. Previous/next uses exactly episode number −1/+1 within this season.
- Season switching reloads the embed URL with `season` and optional `remember=1`;
  it drops the other query parameters. No automatic next-season traversal exists.

Providers are sorted by descending priority, preserving configured order for ties.
The current ID order is:

```text
80: vidnest, vidcore, videasy
70: embedflix
65: vidsrc, vidsrgl, vidscralt
60: vidyt, vidfy
55: mirror, mirroralt
45: vidproalt
40: playxpaas, zxcstream, peachify, cinesrc, vidup, vixscr,
    vidrock, vidking, vidzee, vidlink
35: vidgod, embed2
```

Preserve spelling, labels, quality text, URL casing and query layouts from
`config/embeds.php`. Disabled definitions are filtered; optional `when` rules
support positive and negated type/genre/country lists. No health probing runs;
the first link is the initial provider.

Callback placeholders such as `{callback()}` generate
`{current embed path}?play={encrypted string}`. The plaintext schema is
`{id: providerId, type: callbackName, segment: originalUrlTemplate}`; it does not
contain the selected season or episode. No real encrypted values or keys are
included in these artifacts. For TV, the browser appends `&season=…&episode=…`
to callback iframe URLs, supplying context on the next request. `mirroralt` is
the configured callback provider; it fetches the substituted source URL and
redirects to the response body on success. Callback code currently uses `eval`;
this step does not execute it. Invalid callbacks can throw in debug mode, while
missing configured callbacks fall back; malformed/decryption failures are not
uniformly handled. Preserve valid legacy URL compatibility during the later
callback migration without making these failure quirks a future requirement.

## Intentional corrections reserved for later steps

These are explicit exceptions to preserving behavior, **not implemented here**.

| Correction | Existing behavior | Intended migration behavior |
| --- | --- | --- |
| Upstream failure classification | Detail `findOrFail` catches every Throwable and turns it, or an empty response, into 404 | Distinguish a genuinely missing title from timeout, authentication, rate-limit, service or decoding failure; define stale/unavailable behavior in transport/cache/error steps instead of claiming all are missing |
| Search prefix match | `stripos(...)` at position zero is false, so exact/prefix matches miss +250 | Use an explicit `!== false` comparison; keep the other scoring rules unless separately reviewed |
| English and US filters | `en` / `US` are replaced with null, so discovery is unfiltered for these values | Send the explicitly requested language/country filter, preserving existing URLs |

Other observations (slider sort, old-season episode cap, watchlist ID collisions,
inverted biography disclosure, malformed callbacks, empty Fireline titles) are
recorded for review and are not silently folded into these three authorized
corrections. In fixture browser checks, TV episode 2 also produces three Alpine
errors from hidden next-episode bindings dereferencing null. At 390px, the title
overlay can intercept an Episode List pointer click; keyboard activation opens
the panel. These observations do not prevent recording the existing UI and were
not repaired in this documentation step.

## Fixtures and verification boundary

[Sanitized fixtures](../../tests/fixtures/tmdb/README.md) contain invented media,
people, image paths and error messages, with the upstream JSON structure intact.
They cover movies, TV, people, both genre lists, seasons/episodes, empty lists,
missing/null fields, search and upstream errors. They are not network recordings
and do not imply that the legacy application handles malformed data successfully.
Use the supplied response metadata to distinguish an HTTP failure from a valid
empty result. A [CLI capture helper](capture/README.md) substitutes the HTTP request
class only in its isolated process, then invokes the existing controllers and
views. No application transport, test runner or runtime dependency was introduced.

Validation for this documentation step: parse all JSON fixtures, check references
and scenario invariants, compare route declarations with the table, and run
`git diff --check`. Actual route, browser and failure regression suites belong to
their later plan steps. On the 2026-12-11 retry, all 20 JSON fixtures parsed,
the deliberately malformed body failed parsing as expected, all 13 route paths
were present in the contract table, documentation links resolved, and the listed
search scores and basic fixture invariants passed an isolated data check.
`git diff --check` passed; the untracked documentation and fixture files also
received a separate whitespace check. The completed browser checks additionally
cover the capture matrix, search result order, populated/empty watchlists,
discovery pagination/empty results, episode/provider overlays and error states.
HTTP 503 becomes 404 on details, 200 fallback on embeds and 200 error text on
search, using the real legacy handlers with substituted transport responses.
The Fireline shell comparison passed; its title discrepancy is recorded above.
See the screenshot manifest for checksums, browser details and evidence limits.
