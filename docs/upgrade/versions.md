# Package and skeleton compatibility freeze

Verified **2026-12-11**, for upgrade step 02. Read the existing
[behavior contracts](contracts.md) before implementing this matrix.
This is a source and registry compatibility record, not a completed dependency
upgrade or runtime certification. Application files, manifests and lockfiles
remain at their existing versions in this step.

## Verified release matrix

These were the latest stable releases returned by Packagist and npm at inspection
time. Keep stable resolution; recheck availability immediately before updating.
Caret constraints express the allowed range; the eventual committed lockfiles
must capture exact resolved versions and source references.

| Package | Existing local baseline | Chosen constraint / verified target | Declared platform and compatibility |
| --- | --- | --- | --- |
| `tinymvc/tinycore` | Manifest `^3.0`, installed/locked `v3.3.37` | `^4.3.11` / **4.3.11** | PHP `>=8.2`; runtime engine with `Spark\` namespace |
| `tinymvc/fireline-php` | Absent; old navigation helpers are part of TinyCore | `^1.1` / **1.1.0**, runtime dependency | PHP `^8.2`; TinyCore `^4.0.7`, which includes 4.3.11 |
| `tinymvc/ember` | Absent | `^1.0.5` / **1.0.5**, development dependency | PHP `>=8.2`; TinyCore `^4.3`, which includes 4.3.11 |
| `tinymvc/skeleton` | Older application skeleton, not an installed dependency | **4.3.11** reference snapshot | PHP `>=8.2`; TinyCore `^4.3`; adapt selected files rather than install over Coplay |
| npm `fireline` | Manifest `^1.0.7`, installed/locked **1.1.0** | `^2.1.3` / **2.1.3** | Peer `alpinejs: ^3.15.0`; no package `engines` declaration |
| npm `alpinejs` | Manifest `^3.15.5`, installed/locked **3.17.6** | Retain compatible existing range | Satisfies Fireline 2.1.3's peer requirement |
| npm `vite` | Manifest `^7.1.4`, installed/locked **7.3.8** | Retain for this migration | Installed package declares Node `^20.19.0 || >=22.12.0` |

Registry sources: [TinyCore metadata][core-registry],
[Fireline PHP metadata][php-registry], [Ember metadata][ember-registry],
[skeleton metadata][skeleton-registry], [Fireline 2.1.3 metadata][js-registry].
The Vite and Alpine versions above come from Coplay's local lockfile and installed
package manifests, not a claim about their latest registry releases.

### Immutable source references

| Release | Registry source reference | Published time (UTC, Packagist) |
| --- | --- | --- |
| TinyCore 4.3.11 | [`6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f`][core] | 2026-12-10 06:49:30 |
| Fireline PHP 1.1.0 | [`28e7d8c5bc98271456b13cacf788d60cbb3ca9ec`][fire-php] | 2026-11-24 13:38:00 |
| Ember 1.0.5 | [`0d8334be667f65671c08eb4325d3db85d4ecf117`][ember] | 2026-11-24 15:39:12 |
| Skeleton 4.3.11 | [`042a9d2c80b6948ca1bf783651ac57d93f9ad06b`][skeleton] | 2026-12-10 06:44:30 |

Fireline JS was inspected from the [npm 2.1.3 tarball][js-tarball]. Its metadata
reports git head `0a3d4982da7b59ed10378e7f34822a9cb72d922f` but no repository field;
the npm artifact is the authoritative reference here. Its SHA-512 integrity was
independently recomputed and matched:

```text
sha512-ikYZUwdjhuAXCt0kXO48wQamGi2Sx8J+W5Lgyk5UeVPFJ+Dbkb11Xgv3z87ETZo1LhSlsQqOUThIwufGOBrQoA==
```

### PHP and build environment

- Keep application code compatible with **PHP 8.2 minimum**. The inspected CLI
  is PHP **8.4.28**, Composer **2.8.8**. Package requirements permit 8.2, but no
  PHP 8.2 executable or full target dependency installation was tested here.
  The dependency step must resolve for the minimum platform as well as check
  the real installation; a successful solve under 8.4 alone is insufficient.
- Choose the already installed **Node 26.14.0**, with npm **11.21.3**, for subsequent
  asset verification. It satisfies installed Vite 7.3.8's engine range. No system
  Node installation or Vite major upgrade is needed for this step.
- `curl` is available locally and required for the HTTP transport and native pool.
  File sessions/cache need writable application storage, not database tables.
  Redis remains optional; `ext-redis` is **not** present locally. Do not claim the
  Redis path has been exercised. `pdo_sqlite` is available, but is not required
  by the chosen file-store default.
- TinyCore 4.3.11 adds `tinymvc/laravel-supports ^1.0`, PSR interfaces,
  `fig/http-message-util ^1.1`, and `nyholm/psr7 ^1.8`, alongside
  `doctrine/inflector ^2.0`. These are upstream dependencies, not a switch to a
  different application runtime. Resolve their exact compatible versions in
  step 03. Retain Coplay's explicit `voku/portable-ascii ^2.0` requirement for
  existing slug behavior.

## Skeleton comparison and integration boundary

Compared Coplay's current bootstrap, CLI, manifests, provider list, asset entry,
Vite configuration and controller imports with installed TinyCore 3.3.37 source
and the pinned target source above. The sibling `haahs-alumni` application was
**not inspected**: the owner's mandatory project-only boundary prohibits reading
it, and no in-project copy of its integration was found. The supplied plan says
to use it for integration patterns only. Use the verified upstream contracts
below as the default; no claim of a completed sibling-application comparison is
made. A sanitized copy inside Coplay can be compared later if the owner wants it.

| Surface | Current Coplay | Verified target and action in its later step |
| --- | --- | --- |
| `bootstrap/app.php` | Explicit `config` and `providers` arguments; middleware and web-route chaining | Skeleton uses `Application::create(path: ...)`. Target still accepts `config = 'config'` and loads `bootstrap/providers.php` when providers are omitted. Preserve Coplay's route and CSRF registration in step 05. |
| `public/index.php` | Unconditionally requires autoloader, then `run()` | Skeleton adds `APP_START` and a missing-autoloader guard; retains `run()`. |
| `spark` | Manually adds console provider in `withApp()`, then discards command status | Target uses `withConsoleServices()`, `withCommands(load: routes/console.php)`, and `exit($app->handleCommand())`. The new console route file belongs to step 05. |
| Providers | Application provider listed explicitly | Packages declare `extra.spark.providers`; discovery produces `bootstrap/cache/services.php`, which `withApp()` loads. Keep the application provider and avoid duplicate manual package registration. |
| Composer hooks | Project creation hooks; application helpers autoloaded through `autoload.files` | Skeleton adds `post-autoload-dump` discovery and asset publishing after updates. Resolve dependencies with scripts disabled first; enable compatible hooks after bootstrap migration. Keep required Coplay helpers. Do not import skeleton database migration/setup hooks blindly. |
| Configuration/storage | `config/app.php`, `cache.php`, `database.php`, `cms.php`, `embeds.php`; old bootstrap cache convention | Adopt target configuration shapes and writable paths in step 04. Upstream cache/session defaults are **database**, so explicitly choose **file** for Coplay. Preserve CMS and embed settings. |
| Tests | Behavior fixtures and documentation capture helper; no native application runner | Skeleton `test` sets `APP_ENV=testing` before constructing `Spark\Testing\Runner`; it exposes `php test`, `--filter`, `--testsuite`, `--list-tests`. Add runner, `Tests\` autoloading and `composer test` in step 06. |
| Frontend | Blade, Alpine, Tailwind, Vite, Swiper and custom navigation behavior | Upstream skeleton retains Vite 7/Tailwind 4 conventions. Keep Coplay's Vite input/output and design; add Fireline 2 integration in steps 07–09 rather than replace assets with skeleton defaults. |

Sources: pinned skeleton [`bootstrap/app.php`][skeleton-bootstrap],
[`spark`][skeleton-cli], [`composer.json`][skeleton-composer],
[`test`][skeleton-test], [`package.json`][skeleton-package], and
TinyCore [`Application.php`][application]. Ember's
[`composer.json`][ember-composer] declares `Spark\Ember\EmberServiceProvider`;
it provides development guidance, not the production runtime engine.

## Native API contracts

### Fireline PHP 1.1.0 with Fireline JS 2.1.3

- The adapter namespace is `Spark\Fire`. Use `Fire::render(template, props, title)`
  or `fire(template, props)`, and `Fire::isJs()` / `is_fire_js()` for detection.
  `fire()` without arguments resolves the request-bound `FireService`.
- Detection uses `X-FireLine` with case-insensitive, trimmed values `true`, `1`,
  `yes`, or `on`; it does not require the old AJAX/Accept/header combination.
  `X-FireLine-Preload` and `X-FireLine-Partial` are additional flags only when the
  primary Fireline flag is true. Migrate the old `fireline()` and
  `isFirelineRequest()` call sites together with their layout contract.
- `render()` returns normal HTML for a full-page request, or JSON containing
  `html` and `title` for Fireline. The title parameter wins; otherwise the adapter
  reads the Blade title section **after** rendering and may return null. Use an
  explicit presentation title in the later layout work, given Coplay's recorded
  empty-title baseline. Rendering does not automatically remove a document shell.
- JS defaults to target `#app > div`; `replaceHtml()` requires exactly one element
  root and rejects full documents or a script root. Preserve one persistent
  `#app` shell and return its inner page root for navigation. The same page must
  still produce a complete document on direct load.
- `FireHeaders` preserves/merges `Vary` for `X-FireLine`,
  `X-FireLine-Preload`, and `X-FireLine-Partial`; Fireline responses also get
  no-cache headers and `X-FireLine: 1`. A supplied asset version is emitted as
  `X-FireLine-Asset-Version`. Keep this representation separation on errors too.
- `FireServiceProvider` registers the router `fire` macro, queues `FireMiddleware`,
  and registers `POST /_fire/component` named `fire.component` plus the `@reactive`
  directive. The middleware normalizes validation failures to a 422 JSON envelope
  for Fireline requests. Account for package-provided routes during later route
  verification; Coplay does not need to introduce reactive component features.
- `redirect` and `navigate` return different JSON keys for Fireline, normal HTTP
  redirects otherwise. Preserve search's standalone HTML response and embeds'
  standalone player responses; JSON acceptance alone must not turn them into
  navigation envelopes.
- The npm module exports an Alpine plugin; register it with persist/focus before
  the application's single `Alpine.start()`. `fireStart`, `fireEnd`, `fireError`
  remain; `fireNavigate`, `fireValidation`, `fireUnexpected` also exist. Link and
  form interception default to false. Preserve Coplay's explicit link interception
  and progress integration; do not enable form interception globally by accident.

Sources: [`FireService`][fire-service], [`FireServiceProvider`][fire-provider],
[`FireMiddleware`][fire-middleware], [`FireHeaders`][fire-headers], and npm tarball
`builds/module.js`, `src/index.js`, `src/fetch.js`, `src/dom.js`.

### HTTP requests and native pooling

- `Spark\Http\Client\Http::pool(callable $callback): array` passes an `HttpPool`
  into the callback. The callback must return an array of `HttpRequestContract`
  instances. `$pool->as('key')->get($url, $params)` gives a keyed request;
  configure that request with `withHeaders`, `withTimeout`, `withOptions`, etc.
  Response keys come from request keys, not arbitrary callback-array keys.
  Duplicate keys and invalid entries throw `HttpException`; an empty list returns
  an empty array.
- `HttpPool::execute()` adds all handles to `curl_multi` immediately. There is
  **no native concurrency-limit argument**. Step 14 must bound pool size at the
  application boundary, for example by executing small keyed batches, without
  editing vendor code or introducing another transport framework.
- All handles are cleaned up in `finally`. HTTP error statuses are returned in
  response objects. A cURL failure is collected, then the pool throws its first
  `HttpException` after processing the handles; callers do **not** receive partial
  successful results from that failed pool invocation. Multi-handle setup and
  execution errors also throw. The later pool wrapper must define batch failure,
  optional-content fallback and bounded retry behavior explicitly.
- Pool execution bypasses the request retry loop. Single requests default to two
  retries, 200ms delay, and yield status **0** after exhausted cURL failures.
  Ordinary HTTP 429/5xx responses are not automatically retried by that loop.
  Set explicit connection/total timeouts and retry budgets in the transport step;
  do not treat pool and single-request failure behavior as interchangeable.
- `HttpResponse::json()` converts invalid JSON to `[]`. Validate/decode response
  bodies explicitly when malformed JSON must differ from a valid empty result.
  Keep 404, 401, 429, 5xx and transport failures distinct as required by the
  recorded behavior migration exceptions.

Sources: [`Http.php`][http], [`HttpPool.php`][pool],
[`HttpRequest.php`][http-request], [`HttpResponse.php`][http-response].

### Cache stores, expiry and locks

- `CacheManager::store(?string $name)` selects a configured store; `make($name)`
  selects a namespace in the default store. These are different operations.
  `Cache::make()` also resolves a named namespace. Repository `store(key, value,
  expiry)` writes data; the manager's `store()` does not. Prefer repository
  `put()` for an unambiguous write in application services.
- Configuration supports `default` and `connections` (skeleton convention),
  and also `stores` as an alternative to `connections`. Native drivers are
  `file`, `redis`, `database`. Use `cache.default = file`, with explicit `path`
  and `lock_path`; retain a configured Redis alternative.
- Repository `put/store/set(key, value, expire)` accepts seconds as an integer,
  date strings, date objects or intervals; `null` means no expiry. An integer is
  a relative TTL, **not a Unix timestamp**. Always supply a bounded expiry for
  TMDB content. `remember(key, callback, expire)` uses callback-before-expiry
  ordering and does not acquire a refresh lock. There is no automatic stale
  fallback policy in these methods; the later cache service must retain fresh
  and stale deadlines/data explicitly.
- `lock(key, seconds = 10, owner = null)` returns a `LockHandle`; `get(callback)`
  acquires immediately or returns false. `block(waitSeconds, callback)` waits
  and throws `Spark\Cache\Exceptions\LockTimeoutException` on timeout.
  Callback forms release in `finally`; manual acquisition requires explicit
  release. Lease length and wait timeout are separate seconds-based values.
- Lock ownership is explicit: `owner()`, `release()`, `restoreLock(key, owner)`,
  `extend(seconds)`, and `isOwnedByCurrentProcess()` are available. Use a fresh
  handle for each refresh operation and recheck cached data after acquisition.
  Size the lease for the bounded upstream work; do not use `forceRelease()` as
  ordinary cleanup. This replaces the old static callback-style lock assumption.

Sources: [`Cache.php`][cache], [`CacheManager.php`][cache-manager],
[`Expiration.php`][expiration], [`LockHandle.php`][lock], and
skeleton [`config/cache.php`][cache-config].

### Configuration and writable paths

`Application::create()` accepts a config directory or explicit config array.
Directory discovery uses `bootstrap/cache/config.php`; configuration is accessed
through dotted `getConfig`/`setConfig`, with recursive merges. In CLI testing mode
(`APP_ENV=testing` before creation), the target skips normal environment loading
and bypasses compiled configuration; this does not automatically isolate all
storage or the services manifest. Step 06 must supply isolated paths explicitly.

Use skeleton `app.storage_dir = storage`, `app.temp_dir = storage/framework/temp`,
`app.upload_dir = storage/app/public`, plus the existing views/language paths.
File cache and locks live under `storage/framework/temp/{cache,locks}`; file
sessions use `storage/framework/sessions`. Session configuration moves into its
own file with `default`, `connections`, cookie settings and lifetime **in minutes**
(unlike cache TTL seconds). Select `session.default = file`; do not adopt the
upstream database default or create cache/session tables for this single-server
installation. Preserve existing application settings while applying these shapes.

Sources: [`Application.php`][application], skeleton
[`config/app.php`][app-config], [`config/cache.php`][cache-config],
[`config/session.php`][session-config]. No environment files or secrets were
opened, and the application bootstrap was not executed for this inspection.

### Pagination

Use **`Spark\Paginator\Paginator`** in place of Coplay's
`Spark\Utils\Paginator` import. Its constructor remains
`__construct(int $total = 0, int $limit = 10, string $keyword = 'page')`;
`make()` has the same arguments. `setData(array)` remains available through the
base class. `data(false)` returns the supplied current-page items; `data(true)`
slices at the calculated offset, so do not slice TMDB's already paginated results
again. `through()` returns a transformed array without mutating the paginator.

Totals are clamped to nonnegative values, the page size to at least one, and the
current page to the available range with a minimum of one. Empty totals have
`pages() = 0`, `lastPage() = 1`, and no generated links. Page input must validate
as a positive integer or resolves to one. URLs retain other query parameters and
replace the page parameter. `previousPageUrl()`, `nextPageUrl()`, `generateLinks()`
and `links()` are available. Preserve Coplay's 20-item pages, 10,000-result cap and
existing Prev/Next presentation; reconcile TMDB request page and paginator page
in the later catalog step rather than silently showing mismatched data.

Sources: [`Paginator.php`][paginator], [`SimplePaginator.php`][simple-paginator],
[`AbstractPaginator.php`][abstract-paginator], and current
[`ExploreController.php`](../../app/Http/Controllers/ExploreController.php).

## Verification and handoff

The requested registry command sequence completed successfully with Composer
plugins/scripts disabled and project-local caches/config homes:

```sh
composer --no-plugins --no-scripts show tinymvc/tinycore --all &&
composer --no-plugins --no-scripts show tinymvc/fireline-php --all &&
composer --no-plugins --no-scripts show tinymvc/ember --all &&
npm view fireline version peerDependencies
```

`composer show tinycore --all` lists 4.3.11 but describes the installed 3.3.37
package. The version-specific `composer show tinymvc/tinycore 4.3.11 --all`
and Packagist metadata distinguish the target requirement/source from baseline.
Target APIs were inspected at the pinned GitHub commits; they are not installed
in Coplay's `vendor` directory yet. The npm artifact integrity check passed.

Direct GitHub archive/raw requests were blocked by the sandbox domain allowlist;
the connected GitHub tool supplied individual pinned source files instead.
The web reader could not open registry JSON, but Composer, npm and direct
Packagist/npm metadata requests succeeded. The first npm invocation rejected
using the same null config path for both user and global configuration; separate
empty project-local configs fixed the retry. Inspection artifacts reside only in
ignored `node_modules/.cache/upgrade-compat/` and are not application dependencies.

Both existing lockfiles are currently ignored by `.gitignore` and **untracked**.
In step 03, make `composer.lock` trackable and have Flint include its exact
resolution after the scripts-disabled PHP update. In the JS dependency step,
do the same for `package-lock.json`. Do not rely on ignored local locks as the
release record. No manifest/lock changes are made by this documentation step.

Full dependency solving, minimum-PHP execution, runtime bootstrap, native tests,
browser protocol checks, pooling behavior and cache contention tests remain in
their assigned later steps. Static source inspection establishes the contracts
above, not that the existing application already satisfies them.

Documentation validation passed: reference labels and local links resolve,
release hashes match the retrieved metadata, installed frontend versions match
the baseline table, and whitespace checks pass (including the new untracked
document, which `git diff --check` alone does not inspect).

[core-registry]: https://repo.packagist.org/p2/tinymvc/tinycore.json
[php-registry]: https://repo.packagist.org/p2/tinymvc/fireline-php.json
[ember-registry]: https://repo.packagist.org/p2/tinymvc/ember.json
[skeleton-registry]: https://repo.packagist.org/p2/tinymvc/skeleton.json
[js-registry]: https://registry.npmjs.org/fireline/2.1.3
[js-tarball]: https://registry.npmjs.org/fireline/-/fireline-2.1.3.tgz
[core]: https://github.com/tinymvc/tinycore/tree/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f
[fire-php]: https://github.com/tinymvc/fireline-php/tree/28e7d8c5bc98271456b13cacf788d60cbb3ca9ec
[ember]: https://github.com/tinymvc/ember/tree/0d8334be667f65671c08eb4325d3db85d4ecf117
[skeleton]: https://github.com/tinymvc/skeleton/tree/042a9d2c80b6948ca1bf783651ac57d93f9ad06b
[skeleton-bootstrap]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/bootstrap/app.php
[skeleton-cli]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/spark
[skeleton-composer]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/composer.json
[skeleton-test]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/test
[skeleton-package]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/package.json
[ember-composer]: https://github.com/tinymvc/ember/blob/0d8334be667f65671c08eb4325d3db85d4ecf117/composer.json
[application]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Foundation/Application.php
[fire-service]: https://github.com/tinymvc/fireline-php/blob/28e7d8c5bc98271456b13cacf788d60cbb3ca9ec/src/FireService.php
[fire-provider]: https://github.com/tinymvc/fireline-php/blob/28e7d8c5bc98271456b13cacf788d60cbb3ca9ec/src/FireServiceProvider.php
[fire-middleware]: https://github.com/tinymvc/fireline-php/blob/28e7d8c5bc98271456b13cacf788d60cbb3ca9ec/src/FireMiddleware.php
[fire-headers]: https://github.com/tinymvc/fireline-php/blob/28e7d8c5bc98271456b13cacf788d60cbb3ca9ec/src/FireHeaders.php
[http]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Http/Client/Http.php
[pool]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Http/Client/HttpPool.php
[http-request]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Http/Client/HttpRequest.php
[http-response]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Http/Client/HttpResponse.php
[cache]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Cache/Cache.php
[cache-manager]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Cache/CacheManager.php
[expiration]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Cache/Expiration.php
[lock]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Cache/LockHandle.php
[app-config]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/config/app.php
[cache-config]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/config/cache.php
[session-config]: https://github.com/tinymvc/skeleton/blob/042a9d2c80b6948ca1bf783651ac57d93f9ad06b/config/session.php
[paginator]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Paginator/Paginator.php
[simple-paginator]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Paginator/SimplePaginator.php
[abstract-paginator]: https://github.com/tinymvc/tinycore/blob/6aad313a42e5ea34bd2045d1c89b6ae1dbb6880f/src/Paginator/AbstractPaginator.php
