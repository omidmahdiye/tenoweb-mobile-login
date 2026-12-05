# Changelog

## 1.8.1 — 2026-12-05

- Fix filled button hover/pressed contrast and disabled states in light and dark mode.
- Introduce keyboard-accessible dropdowns and a Jalali log calendar with English digits, preserving native form values and ISO filtering.
- Refine product accents, navigation, notices, saved-key management, help accordions and settings transfer.
- Add short interaction animations with reduced-motion support and responsive browser regression coverage.
- Improve front-form hover/focus colors and rename the toolbar credit label.

## 1.8.0 — 2026-12-05

- Unify mobile/email entry: SMS verification for mobile, password login for existing emails, and configurable signup for new users.
- Add admin and wizard controls for login/signup methods, name collection, mobile password requirements, email confirmation, recovery, remembered sessions and automatic OTP submission.
- Add opt-in generated emails for new mobile accounts with configurable tokens, collision isolation and placeholder mail/recovery protection.
- Redesign compact light/dark forms with clearer Persian labels, accessible password visibility, action feedback and reduced-motion support.
- Improve compact admin readability and refresh bundled screenshots. Include new flow settings in validated JSON export/import.
- Validate authentication and configuration on Persian WordPress, including WooCommerce and standalone flows, replay protection and server-side policy enforcement.

## 1.7.0 — 2026-12-05

- Use Persian plugin names throughout menus, toolbar, dashboards and plugin information.
- Redesign admin surfaces, navigation, controls and typography; add persistent light/dark/system display preference.
- Bundle branded icons, standard and high-resolution banners, and real Persian WordPress screenshots; keep images local and plugin details available during update-service outages.
- Add Teno light and dark form presets with matching standalone page colors and appearance preview.
- Validate RTL interface in Persian WordPress and WooCommerce at desktop, tablet and phone sizes.

## 1.6.3 — 2026-12-05

- Simplify Persian login, signup, code verification and password recovery labels and messages.
- Hide redundant descriptions and irrelevant recovery links while preserving account privacy and actionable errors.

## 1.6.2 — 2026-12-05

- Replace promotional dashboard headings with concise task labels; remove redundant captions and sidebar copy.
- Shorten setup and transfer actions, and correct the login preview guidance.

## 1.6.1 — 2026-12-05

- Use the supplied official Tenoweb vector logo in dashboards and setup wizards.
- Link Tenoweb branding, author and plugin information to tenoweb.com; retain GitHub only for update delivery.

## 1.6.0 — 2026-12-05

- Add a lightweight first-activation setup wizard with Skip, repeat setup from the dashboard, current-setting prefills and save-only-at-finish behavior.
- Add validated JSON settings export/import with credential/local-reference exclusion, preview confirmation, stale-preview rejection, per-user expiring previews, nonce and capability checks.
- Add four login themes, custom colors, width, radius, font, shadow and media-library logo settings with live preview and contrast feedback.
- Apply appearance settings consistently to SMS, password, signup and recovery forms; keep mobile layouts responsive.

## 1.5.0 — 2026-12-05

- Remove the WooCommerce requirement; support verified subscriber SMS signup/login on plain WordPress, a built-in login page and the [teno_sms_login] shortcode.
- Add optional password login, email signup, forgot/reset password and protected logout through WordPress primitives with matching mobile UI.
- Enforce customer password/registration policies server-side while preserving administrative access; keep password login enabled on upgrade and email signup opt-in.
- Add browser-bound CSRF protection, per-IP/identity limits, concurrency locks, safe redirects, generic recovery responses and low-privilege signup roles.
- Preserve WooCommerce My Account, classic-checkout cart/returns and login validation hooks; prevent reset-link conflicts with WooCommerce.
- Give Teno SMS Login/Signup its own blue menu/dashboard, toolbar item and credit widget, separate from Orders SMS.
- Verify WooCommerce and standalone SMS/password/signup/reset flows, policy enforcement, single-use reset links, shortcode/logout and responsive dashboards.

## 1.4.1 — 2026-12-05

- Route customer password login to WooCommerce My Account instead of wp-login.php, including sites using a hidden admin login URL.
- Add a matching mobile-friendly password form with password-manager autocomplete, remember-me, WooCommerce nonce validation and standard login hooks.
- Link password recovery directly to the WooCommerce lost-password endpoint and preserve safe account/checkout returns.
- Verify incorrect/correct passwords, recovery navigation, OTP return and checkout login with wp-login.php blocked, plus 320px/390px/desktop layouts.

## 1.4.0 — 2026-12-05

- Redesign customer phone and OTP screens with scoped styling, local Persian typography, English digits, clear steps and large touch targets.
- Support single-field SMS autofill/paste, automatic complete-code submission, accessible labels, keyboard navigation and quiet expiry/resend timers.
- Add client-side phone/code validation, request timeouts, explicit connection recovery, loading/success states and duplicate-submit protection.
- Preserve server resend limits when editing a number; recover existing sessions without automatically sending another SMS.
- Return classic-checkout logins to checkout and hide the login form for already authenticated customers.
- Keep password login available and expose CSS color variables for store branding.
- Verify desktop and 320px/390px layouts, real local WooCommerce login/checkout flows with mocked SMS, and failure recovery.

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
