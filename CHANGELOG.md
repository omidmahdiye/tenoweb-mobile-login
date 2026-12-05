# Changelog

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
