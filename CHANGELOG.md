# Changelog

All notable changes to `translatable` will be documented in this file.

## v1.0.0 - 2026-12-28

### What's Changed

This major release closes the translation API by default: routes are opt-in and every request must pass an explicit authorization rule. Read the [upgrade guide](UPGRADE.md) before updating.

### Features

- **Breaking:** API routes are disabled by default.
- **Breaking:** requests are rejected with `403` when no token, ability or custom authorizer is configured, including requests from authenticated users.
- **Breaking:** `GET /locales` requires the same authorization as the other endpoints.
- **Breaking:** `provider` and `model_name` are rejected unless they are listed in `translate.allowed_providers` and `translate.allowed_models`.

### Tooling

- Added an upgrade guide.

### Tests

- Updated authorization coverage for the closed defaults.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.3.0...v1.0.0

## v0.3.0 - 2026-12-28

### What's Changed

This security release stops the translation API from being usable by anyone when no authorization rule is configured. Guests are now rejected by default, authorization runs before validation, and the translate endpoint is rate limited.

**Action required:** if your routes are protected only by middleware, configure `routes.api.v1.authorization.ability`, `token` or `using`. Authenticated requests without a rule still work, but each one logs a warning and will be rejected in v1.0.0.

### Features

- Added `routes.api.v1.translate` options to change the rate limit, cap the ids per request and restrict the providers, models and `force` flag a request may use.
- Allowed `laravel/ai` `^0.6.3` alongside `^0.11.0`.

### Fixes

- Requests from guests are rejected with `403` on every endpoint, including `GET /locales`, when no token, ability or custom authorizer is configured.
- Authorization runs before validation, so rejected callers can no longer discover models, locales or providers through validation errors.
- `POST /translate` is limited to 30 requests per minute and 100 ids by default.

### Tooling

- Documented the new defaults and how to configure projects that rely only on middleware.

### Tests

- Added coverage for unconfigured routes, abilities, custom authorizers, request limits and rate limiting.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.2.3...v0.3.0

## v0.2.3 - 2026-12-18

### What's Changed

This release stops translatable models from querying the database schema on every request. Detecting whether a translated attribute has a matching base column now uses a cached column listing per table, which removes a significant amount of `information_schema` load from busy PHP-FPM applications.

### Fixes

- Cached base column detection: column listings are resolved once per table, stored in the configured cache store and memoized per process instead of running a schema query per model and attribute on every request.
- Cached column listings are bypassed while migrations run and invalidated when migrations end or a schema dump is loaded; a failing cache store falls back to the schema lookup.
- Missing translation discovery now detects base columns through the model's own connection.

### Tooling

- Added the `column_cache.enabled`, `column_cache.store` and `column_cache.ttl` configuration options (24 hour TTL by default) and documented them in the README.

### Tests

- Added coverage for cross-process column caching, migration invalidation, the migration bypass, disabled caching and cache store failures.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.2.2...v0.2.3

## v0.2.2 - 2026-05-19

### What's Changed

This release adds Laravel 13 compatibility while carrying forward the recent Laravel AI dependency updates and release-publisher metadata.

### Tooling

- Added Laravel 13 support to the Illuminate component constraints and updated the package test stack for Orchestra Testbench 11 and Pest Laravel 4.1.
- Updated the Laravel AI requirement through the recent dependency bumps up to `^0.6.3`.
- Added release-publisher metadata for future release automation.

### Tests

- Verified the package test suite against Laravel 13 with `composer test`.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.2.1...v0.2.2

## v0.2.1 - 2026-03-12

### What's Changed

#### Fixes

- **Localized updates preserve base columns** - updating a translated attribute on an existing model now only updates the translation record, leaving the underlying table column unchanged unless it still needs to be seeded.

#### Docs and Tooling

- Clarified the `sync_base_attributes` behavior in the README so it matches the localized update flow.

#### Tests

- Added regression coverage to confirm localized updates do not overwrite existing base column values.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.2.0...v0.2.1

## v0.2.0 - 2026-03-09

### What's Changed

This minor release introduces the new AI translation workflow, adds a versioned API surface for translation operations, and expands docs and test coverage.

#### Features

- **AI translation workflow** - added AI-powered translation services, queued translation jobs, accepted/generated metadata, and support for translating all missing values when no request body is provided.
- **Versioned API endpoints** - added `/api/v1` endpoints for locales, translatable models, missing translations, and translation requests.
- **Extensibility improvements** - dispatches a dedicated `AiTranslationsCompleted` event and resolves morph-map aliases when available.

#### Docs and Tooling

- Updated **README** documentation for the new translation flow and package capabilities.
- Added and reorganized **Bruno** requests for locales, models, missing translations, and translate endpoints.

#### Tests

- Added feature tests for **AI translation API**, **queued translations**, **command behavior**, and **locales API** coverage.

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.1.3...v0.2.0

## v0.1.3 - 2026-03-05

### What's Changed

#### Features

- **Fallback on original field value** - now if no value is found for translations in the requested or fallback language it falls back to the original field value instead of returning null

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.1.2...v0.1.3

## v0.1.2 - 2026-02-26

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.1.1...v0.1.2

## v0.1.1 - 2026-02-26

### What's Changed

- code cleanup

**Full Changelog**: https://github.com/pictastudio/translatable/compare/v0.1.0...v0.1.1

## v0.1.0 - 2026-02-25

### Laravel Translatable - Initial release

Single-table polymorphic translations for Laravel Eloquent models, with logic aligned to the Laravel Translatable approach.

#### Features

- **Translatable trait** - Add `Translatable` to any Eloquent model and declare `$translatedAttributes` for single-table polymorphic translations.
- **Unified translations table** - All translations in one `translations` table with `translatable_type`, `translatable_id`, `locale`, `attribute`, and `value`.
- **Locale-keyed input** - Create/update with `attribute:locale` (e.g. `title:en`, `title:it`) or locale-keyed arrays (`en` => `['title' => '...']`).
- **Base attribute sync** - With `sync_base_attributes` enabled (default), translated values are synced to matching model columns when they exist, so you can keep non-null columns (e.g. `name`) without making them nullable.
- **Locale middleware** - `SetLocaleFromHeader` reads a configurable request header (default: `Locale`) and sets the app locale when the value is in the configured `locales` list.
- **Config & migrations** - Publish via `--tag=translatable-config` and `--tag=translatable-migrations`.

#### Improvements

- Default locale configuration (e.g. default locale `it`).
- Timestamps and related fixes for the translation model.
- Additional methods added for completeness.

#### Maintenance

- Dependabot: bump `dependabot/fetch-metadata` from 2.0.0 to 2.5.0 (GitHub Actions).

**Full Changelog**: https://github.com/pictastudio/translatable/commits/v0.1.0
