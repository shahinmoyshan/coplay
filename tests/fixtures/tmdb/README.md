# Sanitized TMDB baseline fixtures

These are **synthetic, hand-authored response bodies**, not downloaded TMDB data.
Names, descriptions, IDs, image filenames and error messages are invented. IMDb
strings are format examples only and must never be resolved against a provider.
`example.invalid` URLs and `/fixture-*.jpg` paths are placeholders; a visual
capture setup must serve local image substitutes. No request headers, credentials,
real callback values or environment-derived configuration are included.

The fixture clock is **2026-12-11T12:00:00Z** (UTC). Older dates represent aired
content; 2099 dates represent future content. A future test runner should freeze
time explicitly. These files are data, with no application test runner or runtime
transport changes. The [documentation capture helper](../../../docs/upgrade/capture/README.md)
uses them to render unchanged application sources in an isolated CLI process.

## Files and endpoint mapping

All ordinary `.json` files preserve upstream object/list nesting. Unless noted
otherwise, assume HTTP 200 with `Content-Type: application/json`. A client method
which returns only `results`, `genres` or `episodes` must extract that field;
the entire response envelope is not a DTO or a prepared Blade view model.

| File | Representative endpoint(s) | Coverage |
| --- | --- | --- |
| `movies.json` | `/trending/movie/day`, `/movie/popular`, `/movie/now_playing`, `/movie/top_rated`, `/movie/{id}/recommendations` | 12 movie summaries with differing popularity/count/rating; list envelope; more than the 10-slide limit |
| `tv.json` | `/trending/tv/day`, `/tv/airing_today`, `/tv/popular`, `/tv/on_the_air`, `/tv/top_rated`, `/tv/{id}/recommendations` | 12 TV summaries, name/first-air date rather than title/release date; high ratings expose slider sort discrepancy |
| `movie-details.json` | `/movie/900001?append_to_response=videos,images,credits` or `external_ids,alternative_titles` | Superset of both append variants; genres, companies/countries/languages, runtime, credits, gallery, supported/unsupported video sites, IMDb fallback fields |
| `tv-details.json` | `/tv/900101` with the same append variants | Creators, network, runtime array, episode counts, last/next episode and season summaries; special, aired, future and undated seasons |
| `people.json` | `/trending/person/day` | Person summary, profile and known-for mixed media |
| `person-details.json` | `/person/900201?append_to_response=combined_credits` | Profile, biography over 50 words, aliases, movie/TV cast and ignored crew credits |
| `genres-movie.json` | `/genre/movie/list` | Movie ID/name pairs |
| `genres-tv.json` | `/genre/tv/list` | TV ID/name pairs, shared Drama ID |
| `season-1.json` | `/tv/900101/season/1` | Aired episodes 1/2; undated episode 3; future episode 4; invalid episode 0 and special-season item to exercise existing filters |
| `season-2.json` | `/tv/900101/season/2` | Two valid aired episodes for default latest-season playback |
| `season-empty.json` | `/tv/900101/season/3` (explicit selection) | Valid season envelope with no episodes |
| `empty-results.json` | Any paginated list/search/discovery endpoint | Successful empty list; not a 404 or transport failure |
| `missing-fields.json` | Edge-case list response | Omitted optional fields, explicit nulls, empty date/overview, unknown genre, missing ID, missing title/name, and TV identity sharing a movie's numeric ID |
| `search-multi.json` | `/search/multi?query=Harbor` | Exact, prefix and interior title matches; year bonus; excluded future, zero-vote and person results |
| `discovery-page-2.json` | `/discover/movie?with_genres=18&page=2` | Page 2, total 10,020, total pages 501: application paginator clamps to 10,000 / 500 pages; intentionally short page of 12 items |
| `errors/responses.json` | Transport metadata, **not** an API body | HTTP status/headers/body file mapping and no-response timeout/connection scenarios |
| `errors/unauthorized.json` | Any endpoint with simulated HTTP 401 | Synthetic authentication failure, containing no credential |
| `errors/not-found.json` | `/movie/999999` with simulated HTTP 404 | Genuine missing resource, distinct from service failure |
| `errors/rate-limited.json` | Any endpoint with simulated HTTP 429 | Rate limit with `Retry-After: 5` in response metadata |
| `errors/unavailable.json` | Any endpoint with simulated HTTP 503 | Service unavailable |
| `errors/malformed-json.txt` | Any endpoint with simulated HTTP 200 | Deliberately truncated JSON; this is the only intentionally unparseable body |

The detail fixtures intentionally contain the union of fields requested by detail
pages and embeds. When checking exact append behavior later, remove unrelated
appended sections or assert the request's append parameter separately. List
responses reused for catalog sections describe shape and ordering, not distinct
real-world popularity/trending results. The missing-fields fixture deliberately
includes invalid records; it does not assert that legacy templates can render
them safely. Future DTO rejection/default policies are not selected here.

## Baseline expectations from these inputs

- Home: merge the first ten entries of each catalog. With the existing Collection
  sort calls, the ten hero IDs remain **900001 through 900010** in ascending input
  order despite the TV fixtures' higher ratings. The helper `time` field remains
  in each hero item. Catalog tabs retain list order.
- `Harbor`: IDs **900001, 900003, 900002**, scores **570, 340, 80**.
  `Harbor 2020`: IDs **900003, 900002, 900001**, scores **1340, 1080, 570**.
  The year modifies ranking, not upstream query filtering. These are pre-fix
  scores; the planned position-zero correction will add 250 to exact/prefix
  matches and must update expectations deliberately.
- People filmography: movie **900001**, then TV **900101** in separate tabs;
  movie **900002** exists only as a crew credit and is not displayed there.
- TV eligible seasons: **2, 1** in reversed display order. Season 2 defaults to
  episode **2**. Explicit season 1 still gets the series-wide cap of 2, so its
  otherwise eligible undated episode 3 is excluded. Unknown explicit episode or
  empty selected season falls back. Playback link outcomes assume auto_embed=true.
- Error metadata distinguishes HTTP 404, 401, 429, 503, invalid JSON and absence
  of an HTTP response. It prescribes no new retry count, cache TTL or status mapping.
  The legacy detail handler conflates thrown failures with 404; the search handler
  returns its error text with default 200 for a caught TMDB client exception.

See [contracts.md](../../../docs/upgrade/contracts.md) for URL, browser storage,
feature-gate and callback contracts. No real upstream or playback request is
required to consume these fixtures.
