# Security & quality audit — November 2026

Scope: PHP and npm dependencies, application code, configuration and the full test suite.

## Result

| Check | Before | After |
|---|---|---|
| Known-vulnerable PHP packages | 6 packages, 14 production advisories + 2 dev | 0 |
| npm advisories | 5 (2 critical, 2 high, 1 moderate) | 0 |
| Test suite (after the update) | — | 1366 pass, 1 skipped, 0 failed |

## Fixed

### PHP dependency updates

Each package moved to the newest release of its current line, which is what `composer update <package>` does for a
patch release. Packages with no advisory moved only because an updated package requires the newer version.

| Package | From | To | Why |
|---|---|---|---|
| symfony/http-foundation | 7.4.16 | 7.4.25 | 6 advisories (CVE-2026-135802, CVE-2026-121619, CVE-2026-118514, …) |
| symfony/routing | 7.4.15 | 7.4.24 | 3 advisories (CVE-2026-118516, CVE-2026-133746, CVE-2026-133754) |
| symfony/http-kernel | 7.4.16 | 7.4.25 | 2 advisories (CVE-2026-123339, CVE-2026-133743) |
| symfony/mailer | 7.4.15 | 7.4.24 | 2 advisories (CVE-2026-133755, CVE-2026-133751) |
| symfony/yaml (dev) | 8.1.2 | 8.1.13 | 2 advisories (CVE-2026-109413, CVE-2026-123792) |
| symfony/mime | 7.4.16 | 7.4.24 | 1 advisory (CVE-2026-45070) |

### npm

`npm audit fix` (no breaking upgrades). These are build tools (Vite and its dependencies); none of them ship to the browser. `npm run build` passes.

## Reviewed, no change needed

- CMS fields rendered with `{!! !!}` (service body, requirements and process, article and page bodies, country notes, FAQ answers) are cleaned on save by `HtmlSanitizerService` through `ContentResourceService::sanitize()`, so stored HTML cannot carry scripts.
- Public forms (contact, booking, estimator, package enquiry, comments) validate through Form Requests, take only whitelisted fields and are rate limited (`throttle:5,1`).
- Dashboard routes sit behind `auth`, `admin` and a write throttle; uploads go through the CMS media services with server-side validation.
- `User::$fillable` excludes `is_admin`, so a stray `fill($request->all())` can't promote a user.
- No secrets or `.env` files tracked in git.

## After merging

On the server: `composer install --no-dev --optimize-autoloader`, then `php artisan optimize`.
