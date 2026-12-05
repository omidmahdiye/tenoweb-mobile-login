# Changelog

## 1.3.2 — 2026-12-05

- Standardize plugin-provided numbers to English digits in dashboard text, previews, validation messages, credit balances, counters and pagination.
- Use English formatting for numeric/date controls and locale-independent credit formatting.
- Preserve Persian/Arabic digit normalization for phone numbers, OTP entry and supported searches.
- Publish a new stable version to verify native updates from 1.3.1.


## 1.3.1 — 2026-12-05

- Fix manual update discovery: clear cached release metadata before WordPress runs its plugin update check.
- Reset the core recent-check timestamp on an authorized Check again request while preserving other plugin results.
- Add regression coverage for stale release caches, fresh WordPress caches, hook priority and permissions.


## 1.3.0 — 2026-12-05

- Replace WordPress presentation classes with a custom responsive Persian RTL dashboard and locally bundled Vazirmatn font.
- Add independent Tenoweb navigation, with a companion switcher when Order SMS is active.
- Add saved-key connection checks, code-length preview, editable security presets, contextual help and save/discard feedback.
- Add date-filtered reports, masked CSV export and accessible confirmations for destructive settings and log deletion.
- Keep server-managed API keys read-only and prevent copying them into database settings.
- Verify settings saves, previews, mobile layouts and standalone/combined operation in a disposable WordPress/WooCommerce site.

## 1.2.1 — 2026-12-05

- Publish the maintenance release through the tested local publisher without GitHub Actions.
- Include release automation and local publishing documentation in the source repository.
- Provide a stable update from 1.2.0 for testing the native WordPress Update now flow. Login, SMS settings and delivery behavior are unchanged.

## 1.2.0 — 2026-12-05

- Add native WordPress update notices, version details and installable packages from stable GitHub releases.
- Cache release metadata, validate version/requirements and repository asset URLs, and support manual Check again.
- Generate release manifests and document the one-time updater installation and future publishing process.

## 1.1.0 — 2026-12-05

- Store keyed OTP hashes, rotate on resend without resetting attempts, expire abandoned sessions and rate-limit session creation.
- Match existing accounts only through verified mobile metadata and serialize verification by phone.
- Preserve standard login until configured, provide password fallback, and declare classic-checkout scope.
- Bound provider responses and disable credential-bearing redirects.
- Add server-managed API key configuration, network-aware uninstall, regression tests, CI and installable ZIP builds.

## 1.0.0

- Original supplied release.
