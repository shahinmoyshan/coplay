# Configuration and writable storage (step 04)

This is a development checkpoint. Bootstrap/CLI migration belongs to step 05;
the TMDB transport and cache services consume the new configuration in their
assigned later steps. Do not release this checkpoint on its own.

The configuration follows the pinned Skeleton 4.3.11 snapshot recorded in
[versions.md](versions.md), checked against installed TinyCore source. No vendor
code, application key, real environment file, or deployment secret is changed.
The example environment template was replaced with documented defaults and empty
credential placeholders without reading environment files. Do not copy it over an
existing deployment's environment file or regenerate an existing `APP_KEY`.

## Application settings

`app.env`, `app.locale`, `app.fallback_locale`, and `app.locale_dir` replace the old
environment/language conventions. Existing timezone, views, language directory,
asset URL and media URL conventions remain. Debug defaults to false when unset;
the example explicitly enables it for local development. Proxy trust defaults to
an empty list. `TRUSTED_PROXIES` accepts comma-separated IPs/CIDRs and
`TRUSTED_PROXY_HEADER` defaults to `x-forwarded-for`; deployment-specific trusted
peers must be configured by the operator.

## Writable directories

| Purpose | Path |
| --- | --- |
| General temporary/compiled view files | `storage/framework/temp` |
| Native file cache | `storage/framework/temp/cache` |
| Native file cache locks | `storage/framework/temp/locks` |
| File sessions | `storage/framework/sessions` |
| Public upload storage | `storage/app/public` |
| Existing application logs | `storage/logs` |

Tracked ignore placeholders keep these directories present without committing
runtime contents. The PHP process needs write access; use the deployment user's
ownership/group, not world-writable permissions. No existing uploads, session
files, cache files or directories were moved or deleted. Any existing upload
mapping to `/uploads/` must be checked when bootstrap/deployment integration is
completed. Application/package manifests under `bootstrap/cache` belong to the
bootstrap step and must not be mistaken for the disposable TMDB cache.

## Cache, sessions and optional databases

- `CACHE_STORE=file` selects native Spark file caching; `CACHE_DRIVER` is no longer
  consumed. Explicit `path` and `lock_path` keep new cache files separate.
- Legacy `storage/cache` entries are disposable and incompatible with the new
  cache format. **Never copy, load, deserialize or warm them into the new store.**
  Let the new cache start empty. Legacy cleanup can happen separately after
  rollout/rollback needs are settled; this step performs no cleanup.
- Redis is optional (`CACHE_STORE=redis`, independently `SESSION_DRIVER=redis`)
  and requires the PHP Redis extension and a reachable server. Existing Redis
  connection variable names remain. The prefixes append `:v4:cache` and
  `:v4:session` to `REDIS_PREFIX`, preventing reuse of legacy keys and separating
  sessions from cache. Do not flush a shared Redis database.
- `SESSION_DRIVER=file` uses native file sessions. Lifetime is **minutes** (120
  by default). The default cookie name is `PHPSESSID`, with configurable cookie
  settings, HTTP-only cookies, Lax same-site behavior and HTTPS auto-detection.
  Existing native session files are not imported; active server sessions may
  restart when the new storage path takes effect. Browser watchlist storage is
  unrelated and unchanged.
- `database.default` replaces `database.driver`; connection entries use
  `database` for the database name/path. The native `connections.default` fallback
  retains compatibility with an explicitly selected PDO driver such as `mysql`.
  SQLite's existing path remains the optional default. No database is opened,
  created, migrated or required by file sessions/cache, and no queue is added.

## TMDB configuration contract

`tmdb.access_token` reads the existing `TMDB_API_KEY` bearer token variable.
Defaults are HTTPS API v3, language `en-US`, and no regional restriction. The
future transport must require HTTPS, validate nonempty credentials without logging
them, and validate positive timeouts/concurrency before sending requests. Defaults
are a 3-second connection timeout, 10-second total timeout, and 4 active requests.
The current client is deliberately unchanged until its transport migration step.

`tmdb.cache.store` inherits `CACHE_STORE` unless `TMDB_CACHE_STORE` is supplied.
The `tmdb:v1` prefix is the starting payload schema namespace; later cache key work
must also include resource identity, language, region, filters and pagination.

| Policy | Fresh seconds | Total retention including stale seconds |
| --- | ---: | ---: |
| Catalog | 300 | 3600 |
| Detail | 3600 | 86400 |
| Reference data | 86400 | 604800 |
| Search | 60 | 300 |

These are configurable starting defaults, not a stale implementation. Stale TTL
is measured from the successful fetch, **not added after freshness expires**.
The later cache service must enforce positive, bounded durations with stale TTL
at least fresh TTL, and set explicit physical expiry. Confirmed missing content
has a separate 60-second negative TTL; authentication, timeout, rate-limit and
other upstream failures must never become negative entries. Retry budgets,
refresh leases, stale behavior and endpoint-to-policy mapping remain for the
assigned transport/cache steps.

## Verification boundary

Run `find config -name '*.php' -print0 | xargs -0 -n1 php -l` from the project root.
Configuration can also be evaluated with a stub `env()` and an isolated native
cache/session smoke check without loading application bootstrap, actual
environment files or generated bootstrap caches. Redis connectivity and browser
routes are not certified by this configuration-only step.

Verified on PHP 8.4.28: all seven configuration files passed syntax checks;
isolated default/override evaluation, proxy-list normalization, writable directory
checks, native file-cache round trip/expiry and native file-session round trip
passed. Fixture storage was created beneath the project's ignored package cache
and removed afterward. No application bootstrap, environment loader, Redis
connection or database connection was used for these checks. PHP 8.2 execution
remains part of the final compatibility verification.
