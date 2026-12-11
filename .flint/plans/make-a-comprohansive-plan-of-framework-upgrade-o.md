# make a comprohansive plan of framework upgrade of this coplay with tinymvc/spark with fireline-php and latest fireline-j

Project: /home/shahin/projects/coplay
Reference application: /home/shahin/projects/haahs-alumni
Scope: Implementation plan only. No files were modified during planning.

Current baseline:
- PHP requirement >=8.2; TinyCore locked to 3.3.37; Fireline JS locked to 1.1.0.
- No standalone fireline-php package, Ember integration, or application test runner.
- HomeController combines home, catalogs, details, search, API documentation, and embeds.
- TMDB requests use HTTP, mutable movie/TV client state, loosely typed arrays, and sequential requests.
- Cache calls are scattered across controllers; some entries have no explicit expiry.
- TmdbContent combines API data, mutable presentation state, and magic methods.
- Blade templates contain data transformation, generated HTML, and inline JavaScript.
- EmbedDispatcher mutates TMDB data while selecting seasons, episodes, and playback links.

Target:
- PHP 8.2-compatible application code using TinyMVC/Spark native conventions.
- TinyCore 4.3.11, fireline-php 1.1.0, Fireline JS 2.1.3, and Ember 1.0.5, subject to release revalidation at implementation.
- Ember as a development dependency and API guidance tool; TinyCore remains the runtime engine.
- Latest compatible skeleton bootstrap, CLI, configuration, testing, and asset conventions.
- Immutable TMDB DTOs, explicit presentation models, focused controllers, and injected services.
- Native curl_multi HTTP pools with bounded concurrency and defined failure behavior.
- Native Spark cache stores with consistent keys, expiry, stale fallback, and locking.

Preserve:
- Existing public URLs, route names, slug formats, query parameters, and feature flags.
- Coplay’s visual design, configurable colors, movie/TV sections, people pages, and search behavior.
- Browser watchlist data and its persisted storage key.
- Embed URLs, provider ordering, callbacks, fallbacks, season selection, and episode navigation.

Implementation boundaries:
- Use haahs-alumni for framework integration patterns, not its authentication, finance, database, or dashboard features.
- Keep the existing Blade, Alpine, Tailwind, Vite, and Swiper frontend.
- Do not edit vendor code or introduce another HTTP/cache framework.
- Introduce interfaces only at useful substitution boundaries, particularly outbound TMDB transport.
- Default to native file cache and file sessions for a single-server installation; retain configurable Redis support.
- Do not add database tables or queue workers unless the selected deployment actually needs them.
- Tests and commands named below are created in their corresponding steps before later steps depend on them.
- Run commands from the project root. Use isolated test storage and fixture responses rather than production services.
- Intermediate foundation steps are development checkpoints; release only after all final verification passes.

## Phase 1 — Freeze Compatibility and Migration Contracts

### Step 01 — Record Coplay’s existing behavior
Create docs/upgrade/contracts.md covering every route in routes/web.php, its method, name, parameters, response representation, and feature gates.
Record catalog sections, slider ordering, search ranking, watchlist storage shape, and embed callback parameters.
Add sanitized TMDB fixtures for movies, TV, people, genres, seasons, empty results, missing fields, and upstream errors.
Identify intentional corrections separately: upstream failures becoming 404s, search matches at position zero, and omitted English/US filters.
Capture representative desktop/mobile screenshots before implementation.
Verify: git diff --check
Checkpoint: yes
Timeout: 45m

### Step 02 — Freeze the package and skeleton compatibility matrix
Record the verified release versions, source references, and PHP requirements in docs/upgrade/versions.md.
Recheck registry availability before updating; use stable releases and commit exact resolved versions through lockfiles.
Start with TinyCore ^4.3.11, fireline-php ^1.1, Ember ^1.0.5, and fireline ^2.1.3.
Compare current skeleton files and haahs-alumni integration against installed package source.
Record native contracts for Fireline, Http::pool, cache locks, configuration, and Spark\Paginator\Paginator.
Document the chosen Node version and the installed Vite package’s engine requirement.
Verify: composer show tinymvc/tinycore --all && composer show tinymvc/fireline-php --all && composer show tinymvc/ember --all && npm view fireline version peerDependencies
Checkpoint: yes
Timeout: 40m

## Phase 2 — Upgrade Dependencies and Framework Skeleton

### Step 03 — Resolve PHP dependencies without executing the old bootstrap
Update composer.json with the selected runtime packages, Ember under require-dev, and ext-curl as a required extension.
Preserve App autoloading and bootstrap/helpers.php; add Tests autoloading.
Set Composer’s platform PHP to 8.2.0 so resolution does not silently depend on the development machine’s newer PHP.
Update the relevant dependencies with scripts disabled while the bootstrap is incompatible.
Keep portable-ascii if still needed for existing slug generation.
Verify: composer validate --strict && composer check-platform-reqs
Checkpoint: yes
Timeout: 45m

### Step 04 — Migrate configuration and writable storage conventions
Update config/app.php to current locale, environment, directory, and proxy configuration conventions.
Replace the legacy sqlite cache-driver configuration with native file and Redis stores using CACHE_STORE.
Configure file sessions explicitly and update database configuration structure without introducing a database dependency.
Add config/tmdb.php for credentials, HTTPS base URL, language, region, timeouts, concurrency, and cache policies.
Update .env.example and storage placeholders; preserve the existing APP_KEY and existing secrets.
Document that legacy cache files are disposable and must not be loaded as the new cache format.
Verify: find config -name '*.php' -print0 | xargs -0 -n1 php -l
Checkpoint: yes
Timeout: 55m

### Step 05 — Replace bootstrap and CLI integration
Modernize bootstrap/app.php, public/index.php, spark, provider loading, and routes/console.php using the current skeleton.
Use Application::create(path: ...) and the current console lifecycle, including command exit codes.
Enable package discovery and confirm fireline-php registers once; inspect its automatic middleware registration before adding anything manually.
Mechanically replace fireline(), Route::fireline(), and isFirelineRequest() with the installed adapter equivalents.
Change the old paginator import to Spark\Paginator\Paginator.
Restore Composer discovery hooks after the application can boot; retain only relevant asset publishing behavior.
Verify: composer dump-autoload && php spark list && php spark route:list
Checkpoint: yes
Timeout: 60m

### Step 06 — Install native test scaffolding and Ember guidance
Add the skeleton’s test entrypoint, Tests\TestCase, Unit/Feature/Integration directories, and composer test script.
Configure temporary cache/session/storage paths and an injectable fixture transport so tests never call TMDB accidentally.
Add BootstrapTest covering provider discovery, route registration, required directories, and duplicate Fireline registration.
Run Ember installation where generated guidance paths are writable; preserve existing project instructions.
Use Coplay’s installed Ember references and source for subsequent API checks.
Verify: php test --filter=BootstrapTest && php spark ember:lookup HttpPool
Checkpoint: yes
Timeout: 55m

## Phase 3 — Migrate Fireline as One Protocol Upgrade

### Step 07 — Establish the new full-page and navigation layout contract
Replace resources/views/layout/master.blade.php with a current Fireline-aware shell, retaining its existing public view contract during migration.
Use is_fire_js() and fire() to return full HTML for native visits and the adapter envelope for Fireline visits.
Keep exactly one navigation fragment root matching #app > div.
Keep assets and shared navigation outside the replaced region; include the CSRF meta token.
Add FirelineResponseTest for direct HTML, navigation envelopes, titles, empty watchlist, and error representations.
Keep embed documents separate from the main navigation shell.
Verify: php test --filter=FirelineResponseTest
Checkpoint: yes
Timeout: 55m

### Step 08 — Upgrade Fireline JS and initialize Alpine once
Update fireline to the selected 2.x release and regenerate package-lock.json.
Register Fireline, persist, and focus before the single Alpine.start() call.
Configure the target selector, CSRF token, supported error callbacks, and progress behavior from installed source.
Replace reliance on obsolete Fireline internals and remove duplicate error listeners.
Prefer explicit navigation attributes on application links; preserve native external, download, iframe, and modified-click behavior.
Retain NProgress only if it still serves a distinct purpose.
Verify: npm ci && npm run build && npm ls fireline alpinejs
Checkpoint: yes
Timeout: 55m

### Step 09 — Add browser verification for the protocol boundary
Add a small Playwright development test setup and npm run test:e2e script.
Create a fixture-backed test server with isolated storage and no live TMDB access.
Cover initial rendering, repeated navigation, back/forward, page titles, loading completion, and server/network errors.
Verify CSRF rejection and successful search submission with a valid token.
Check that native and Fireline responses retain the adapter’s representation-specific headers.
Verify: npm run test:e2e -- tests/browser/navigation.spec.js
Checkpoint: yes
Timeout: 60m

## Phase 4 — Build Typed TMDB Data and Concurrent Transport

### Step 10 — Introduce media identity and summary DTOs
Create app/Enums/MediaType.php and focused final readonly DTOs under app/Data/Tmdb.
Start with GenreData, MediaSummaryData, and MediaPageData, with documented typed item arrays.
Use explicit movie/TV identity instead of guessing from title/name availability.
Normalize nullable dates, image paths, vote values, language, and missing optional fields.
Require valid identity fields and reject malformed payloads explicitly.
Add TmdbSummaryDataTest using the baseline fixtures.
Verify: php test --filter=TmdbSummaryDataTest
Timeout: 50m

### Step 11 — Introduce movie and TV detail DTOs
Add MovieDetailsData and TvDetailsData with only fields consumed by Coplay.
Model credits, images, trailers, external IDs, and alternative titles with focused nested DTOs.
Keep movie and TV differences explicit, including runtime, seasons, and next/last episode data.
Keep DTOs independent of routing, HTML, cache stores, and playback selection.
Add TmdbDetailDataTest for complete, partial, null-heavy, and malformed detail responses.
Verify: php test --filter=TmdbDetailDataTest
Timeout: 60m

### Step 12 — Introduce people, season, and episode DTOs
Add PersonDetailsData, SeasonData, and EpisodeData.
Map combined credits using explicit media types and handle duplicate credits deliberately.
Preserve nullable air dates, empty seasons, episode numbers, and missing artwork.
Keep selected season, selected episode, playback links, and current UI state outside these DTOs.
Add TmdbRelatedDataTest covering people and TV edge cases.
Verify: php test --filter=TmdbRelatedDataTest
Timeout: 55m

### Step 13 — Replace the mutable TMDB client with a stateless transport
Create app/Contracts/TmdbTransport.php and app/Services/Tmdb/TmdbHttpClient.php.
Pass media type and endpoint parameters explicitly; remove setType() from the new design.
Use the configured HTTPS TMDB base URL, bearer authentication, verified TLS, and explicit connection/total timeouts.
Validate HTTP status and JSON structure before mapping data.
Distinguish missing content, invalid credentials, throttling, transport failure, upstream failure, and malformed responses.
Add sanitized diagnostics without tokens or upstream response dumps.
Verify: php test --filter=TmdbHttpClientTest
Checkpoint: yes
Timeout: 60m

### Step 14 — Add bounded native HTTP pooling
Add a batch method using Spark’s native Http::pool and named request keys.
Configure headers and timeouts on every pooled request; do not assume fluent-client settings propagate into the pool.
Deduplicate identical endpoint/query combinations and preserve request keys independently of completion order.
Start with configurable concurrency of five; split larger sets into bounded batches because the inspected pool has no concurrency-limit argument.
Pool independent requests only; selected-season requests still depend on validated TV details.
Add a concurrent local stub server and a real transport test proving overlapping requests.
Verify: php test --filter=TmdbHttpPoolTest
Checkpoint: yes
Timeout: 60m

### Step 15 — Define retry and pool-failure behavior
Add a total request-work deadline and a small retry budget for idempotent TMDB GETs.
Handle 429 Retry-After and selected transient failures within that budget; do not retry authentication errors or genuine 404s.
Account for native pool behavior: transport failure throws for the entire batch and does not expose completed responses to the caller.
Mark that batch unavailable, use eligible stale entries, and allow required-data recovery only within the remaining deadline.
Do not replay an entire failed optional batch or assume native pool retries exist.
Add TmdbFailurePolicyTest for timeouts, 429, 401, 404, 5xx, invalid JSON, and exhausted deadlines.
Verify: php test --filter=TmdbFailurePolicyTest
Checkpoint: yes
Timeout: 55m

## Phase 5 — Centralize Caching and Typed Repository Access

### Step 16 — Implement TMDB cache keys and storage boundaries
Create app/Services/Tmdb/TmdbCache.php using native Spark cache repositories.
Build versioned keys from endpoint, media type, ID, canonical query parameters, language, region, page, season, and append fields.
Exclude credentials and browser session data from keys and values.
Store validated arrays and cache metadata, then reconstruct DTOs on reads; avoid serialized application objects.
Use a Coplay/environment-specific namespace and document local file-store assumptions.
Add TmdbCacheKeyTest for collisions, query ordering, and namespace separation.
Verify: php test --filter=TmdbCacheKeyTest
Checkpoint: yes
Timeout: 50m

### Step 17 — Implement explicit freshness and stale policies
Configure initial TTLs: genres 24 hours; catalogs/recommendations 30 minutes; details/people 6 hours; seasons 15 minutes; searches 2 minutes.
Use bounded stale-on-error windows for suitable public metadata, with separate fresh and hard-expiry timestamps.
Cache valid empty responses; never cache authentication failures, throttling, malformed data, or server errors as successful empties.
Limit negative caching to genuine missing resources with a short configurable TTL.
Use a controllable clock in TmdbCachePolicyTest to verify expiry without sleeping.
Verify: php test --filter=TmdbCachePolicyTest
Timeout: 55m

### Step 18 — Prevent cache stampedes and handle cache failures
Use owner-aware native locks because remember() alone does not serialize concurrent misses.
Acquire per-key locks without holding one lock while blocking on another; recheck cache after acquisition.
Set lock leases longer than the bounded fetch deadline and release owned locks in finally blocks.
Serve eligible stale data on contention; otherwise wait briefly and recheck before returning a controlled failure.
Handle unavailable cache storage by falling back to bounded uncached fetches and sanitized logging.
Add TmdbCacheConcurrencyTest with multiple processes and an isolated native file store.
Verify: php test --filter=TmdbCacheConcurrencyTest
Checkpoint: yes
Timeout: 60m

### Step 19 — Assemble the typed TMDB repository
Create app/Services/Tmdb/TmdbRepository.php to coordinate cache lookup, pooled misses, response validation, and DTO mapping.
Expose focused methods for catalogs, details, discovery, people, search, and seasons.
Resolve cache hits before building a pool; warm requests must make no outbound requests.
Deduplicate repeated lookups within one request without keeping request-specific state in a singleton.
Add TmdbRepositoryTest for cold, warm, mixed-hit, partial-failure, and all-failure batches.
Verify: php test --filter=TmdbRepositoryTest
Checkpoint: yes
Timeout: 60m

## Phase 6 — Refactor Controllers and Blade by Feature

### Step 20 — Replace card magic methods with explicit presentation data
Create MediaCardViewModel and a shared image/URL presentation helper under app/ViewModels and app/Support.
Compute display title, year, artwork, score, genre links, and canonical route URLs outside Blade.
Migrate video-card, video-list, ajax-card, and person components to explicit properties.
Replace generated raw genre HTML with escaped Blade loops.
Retain existing component names where they remain meaningful.
Add MediaCardRenderingTest for movie/TV identity, missing dates/images, and escaped external data.
Verify: php test --filter=MediaCardRenderingTest
Timeout: 60m

### Step 21 — Extract the home-page service
Create HomePageService and reduce HomeController to request handling and Fireline rendering.
Fetch movie genres, TV genres, trending movies, trending TV, and trending people through one cache-aware batch.
Preserve section names and slider selection using a deterministic comparator.
Render available sections when optional upstream data fails; show an explicit unavailable state when all required data fails.
Migrate videos.blade.php, slider, and people includes to the new presentation contract.
Add HomePageTest asserting output and outbound-request counts.
Verify: php test --filter=HomePageTest
Timeout: 60m

### Step 22 — Migrate the movie catalog
Create MovieController and a shared CatalogService for genuinely common catalog assembly.
Migrate popular, now-playing, and top-rated movie sections to the typed repository.
Preserve /movie, its named-route behavior, and section ordering.
Use pooled cache misses and avoid per-card API requests.
Add MovieCatalogTest for normal, empty, cached, and partially unavailable sections.
Verify: php test --filter=MovieCatalogTest
Timeout: 50m

### Step 23 — Migrate the TV catalog
Create TvController using the shared catalog assembly where appropriate.
Migrate airing-today, popular, on-the-air, and top-rated TV sections.
Preserve /tv and existing section behavior while keeping TV-specific fields explicit.
Verify that a movie request followed by a TV request cannot leak media type or genre state.
Add TvCatalogTest.
Verify: php test --filter=TvCatalogTest
Timeout: 50m

### Step 24 — Migrate detail services and detail-page views
Create MediaDetailsService and VideoPageViewModel.
Fetch detail data and independent recommendations through cache-aware requests; retain append_to_response for related detail payloads.
Replace HomeController::findOrFail() and distinguish genuine 404s from upstream outages.
Migrate video.blade.php and its information, credits, gallery, trailer, and similar-content includes.
Move title/runtime/date transformations out of templates and use safe public-data serialization.
Add MediaDetailsPageTest for movies, TV, missing resources, and unavailable optional sections.
Verify: php test --filter=MediaDetailsPageTest
Checkpoint: yes
Timeout: 60m

### Step 25 — Migrate discovery filters and pagination
Keep ExploreController focused on route/input handling and delegate discovery to a service.
Validate media types, numeric slug suffixes, page bounds, and supported filter formats.
Preserve the current 10,000-result navigation cap until the verified endpoint contract requires a deliberate change.
Use Spark\Paginator\Paginator with DTO-backed items and preserved filter query strings.
Apply explicit English and US filters instead of silently removing them.
Replace the raw HTML heading with escaped structured Blade content.
Verify: php test --filter=ExplorePageTest
Timeout: 55m

### Step 26 — Separate people pages from discovery
Create PersonController and PersonPageService.
Load person details and combined credits through the typed repository, with separate movie/TV genre mappings.
Preserve /people/{slug}, biographies, artwork, and filmography grouping.
Handle missing profile images, dates, and empty credits without template warnings.
Add PersonPageTest, including a person with both movie and TV credits.
Verify: php test --filter=PersonPageTest
Timeout: 50m

### Step 27 — Extract validated search and ranking
Create SearchController, SearchRequest, and SearchService.
Retain POST /search and document its ordinary HTML-fragment response for the existing search consumer.
Preserve minimum query length, year suffix handling, and ranking intent while fixing position-zero title matches.
Handle person results from search/multi explicitly rather than treating every result as movie/TV data.
Use short-lived normalized search caching and explicit error statuses.
Add SearchTest for ranking, short queries, validation, escaping, and upstream failure.
Verify: php test --filter=SearchTest
Timeout: 55m

### Step 28 — Modernize search interaction and lifecycle
Move searchBox from inline Blade scripts into resources/app/components/search.js.
Use one request mechanism with CSRF support, debouncing, cancellation, stale-response protection, and finally-based loading cleanup.
Keep the search fragment contract consistent with the server; do not send raw HTML to a Fireline envelope consumer.
Show useful empty/error states and preserve keyboard interaction.
Remove Axios only if no remaining consumer uses it.
Add browser coverage for fast typing, failures, and search after navigation.
Verify: npm run build && npm run test:e2e -- tests/browser/search.spec.js
Timeout: 55m

## Phase 7 — Refactor Embed Services and Remaining Frontend Code

### Step 29 — Replace mutable embed configuration
Move embed domain code from app/Lib/Embed into app/Services/Embed and app/Data/Embed.
Replace EmbedConfiguratorFromTmdb with an explicit mapper from detail DTOs to EmbedContext.
Replace mutable configuration updates with per-movie or per-episode values.
Rename Embed to EmbedLinkBuilder and separate URL substitution from provider eligibility rules.
Keep configured provider order, placeholders, feature flags, and callback format.
Add EmbedLinkBuilderTest.
Verify: php test --filter=EmbedLinkBuilderTest
Checkpoint: yes
Timeout: 60m

### Step 30 — Extract movie embed orchestration
Create EmbedController and EmbedPlaybackService to replace the HTTP responsibilities of EmbedDispatcher.
Use TmdbRepository for movie metadata and construct an explicit EmbedPageViewModel.
Preserve origin checks, feature gates, native embed responses, and provider fallback selection.
Keep request-dependent links and encrypted callback tokens out of shared TMDB caches.
Migrate the movie path and relevant embed Blade views.
Add MovieEmbedTest with fixture provider configuration.
Verify: php test --filter=MovieEmbedTest
Timeout: 55m

### Step 31 — Extract TV episode selection
Create TvEpisodeSelector and migrate TV embed assembly into EmbedPlaybackService.
Validate requested seasons and episodes against available data.
Preserve current selection behavior while distinguishing aired episodes, unavailable episodes, and series without usable seasons.
Fetch only the selected season after details resolve; never fetch every season eagerly.
Build episode links from independent contexts to prevent cross-episode mutation.
Migrate playlist/season/episode views and add TvEmbedTest.
Verify: php test --filter=TvEmbedTest
Checkpoint: yes
Timeout: 60m

### Step 32 — Migrate callbacks and fallbacks without breaking existing links
Rename and move EmbedCrawler to EmbedCallbackResolver, preserving registered provider callbacks.
Validate decrypted token shape and provider identifiers before dispatch.
Retain compatibility with existing callback payloads and the existing APP_KEY.
Move fallback rendering into a focused service and preserve native response/redirect behavior.
Remove obsolete I-prefixed interfaces only after their useful contracts have been migrated.
Add EmbedCallbackTest for valid legacy tokens, malformed tokens, missing providers, and fallback behavior.
Verify: php test --filter=EmbedCallbackTest
Checkpoint: yes
Timeout: 55m

### Step 33 — Simplify theme and asset rendering
Replace app/Lib/TailwindHelper.php’s mixed asset/theme responsibilities with a focused Theme helper under app/Support.
Keep configurable primary/accent colors and any currently used color/font accessors.
Use native @vite rendering for assets and a small Blade component for validated theme variables.
Correct obsolete configuration access such as lang, tagline, and debug to their current qualified keys.
Update API documentation and error views alongside a small PageController where needed.
Add ThemeRenderingTest without introducing a visual redesign.
Verify: php test --filter=ThemeRenderingTest && npm run build
Timeout: 55m

### Step 34 — Extract remaining Alpine components and preserve watchlists
Move player, countdown, video information, and watchlist logic into named modules under resources/app/components.
Preserve the existing persisted watchlist key and accept previously stored entries.
Introduce an explicit minimal browser payload rather than serializing full detail DTOs.
Make Swiper initialization and teardown safe during rapid navigation and pending dynamic imports.
Remove page-specific global scripts after their modules are registered.
Add browser coverage for watchlist persistence, repeated navigation, slider cleanup, and season changes.
Verify: npm run build && npm run test:e2e -- tests/browser/media.spec.js
Checkpoint: yes
Timeout: 60m

## Phase 8 — Remove Legacy Code and Prove the Upgrade

### Step 35 — Remove superseded classes and finish PHP cleanup
Delete the old TmdbClient, TmdbContent, TmdbCollection, GenreCollection, and interfaces after every consumer has migrated.
Remove obsolete EmbedDispatcher/configurator classes and compatibility shims.
Update imports, service bindings, route handlers, and Blade references.
Apply strict types, explicit visibility, parameter/return types, and PHP 8.2-compatible readonly usage throughout touched application classes.
Remove unused imports, dead helpers, and comments that merely repeat implementation.
Create a final old-to-new file map in docs/upgrade/migration-map.md.
Verify: composer dump-autoload --optimize --strict-psr && find app bootstrap config routes -name '*.php' -print0 | xargs -0 -n1 php -l && git diff --check
Checkpoint: yes
Timeout: 55m

### Step 36 — Complete route and failure regression coverage
Add RouteContractTest covering all original public routes and names.
Exercise native and Fireline representations, invalid IDs/types/pages, missing metadata, upstream failures, and disabled features.
Verify escaped TMDB content, search CSRF behavior, and embed origin/callback rules.
Ensure optional failures do not turn an otherwise usable page into a 404.
Confirm warm-cache paths preserve the same visible content as cold paths.
Run the complete native and browser suites.
Verify: php test && npm run test:e2e
Checkpoint: yes
Timeout: 60m

### Step 37 — Verify concurrency, cache effectiveness, and diagnostics
Add a reproducible fixture-backed benchmark command under tests/benchmarks.
Compare sequential fixture fetches with cold pooled fetches using a truly concurrent local server.
Assert bounded in-flight requests, stable request-key mapping, and zero outbound calls on warm-cache reads.
Exercise concurrent cold misses and confirm bounded upstream work and lock release after failures.
Record median timings, request counts, and memory usage without imposing flaky wall-clock assertions on unit tests.
Add minimal sanitized diagnostics for cache outcomes, upstream statuses, and durations.
Verify: php tests/benchmarks/tmdb.php && php test --filter=TmdbCacheConcurrencyTest
Timeout: 60m

### Step 38 — Verify PHP 8.2 and reproducible production builds
Add or update CI to run the native suite on actual PHP 8.2 and the deployment PHP version.
Run clean Composer and npm installs from lockfiles with required extensions.
Verify a production no-dev installation boots and serves representative routes without Ember.
Check that package discovery and asset publishing do not depend on development-only classes.
Build frontend assets using the documented Node version and run dependency advisory checks.
Treat PHP 8.2 execution as required evidence; the inspected local PHP 8.4 runtime alone is insufficient.
Verify: composer validate --strict && composer check-platform-reqs && php test && npm ci && npm run build && composer audit && npm audit --omit=dev
Checkpoint: yes
Timeout: 60m

### Step 39 — Document and rehearse the release and rollback
Update README installation, configuration, build, testing, cache maintenance, and troubleshooting instructions.
Document CACHE_DRIVER migration, TMDB settings, file-store permissions, optional Redis setup, and the required PHP extensions.
Add a namespace-specific TMDB cache-clear command; avoid flushing unrelated cache/session data.
Assign the same release asset identifier to Fireline’s server and client configuration and test stale-client reload behavior.
Rehearse release installation in a disposable environment with matching PHP code and built assets.
Rehearse rollback to the previous complete release, preserving APP_KEY and browser watchlists.
Record final verification results and any unavailable deployment-specific checks; do not deploy as part of this planning task.
Verify: php spark route:list && php test && npm run test:e2e && npm run build && git diff --check
Checkpoint: yes
Timeout: 60m
