=== ورود پیامکی تنو ===
Tags: woocommerce, sms, sms-ir, persian
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.8.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

SMS.ir one-time-code customer login with Persian UI and Iranian mobile-number normalization.

== Description ==

SMS.ir one-time-code customer login with Persian UI and Iranian mobile-number normalization. WooCommerce is optional. SMS login requires an SMS.ir account with an approved template and credit.

The companion Tenoweb plugin is optional. Both share the SMS.ir API key stored in WordPress settings; TENOWEB_SMS_API_KEY in wp-config.php overrides it.

== Installation ==

1. Install on WordPress; WooCommerce is optional.
2. Upload the installable plugin ZIP through Plugins > Add New.
3. Configure the API key and approved SMS.ir template.
4. Open ورود پیامکی تنو > ورود و ثبت‌نام to configure password login/signup and an optional page containing [teno_sms_login].
5. Use the dashboard login-page link; standalone sites have a built-in page. Validate on staging before enabling on a live site.

== Login flow settings ==

Use ورود پیامکی تنو > ورود و ثبت‌نام to choose mobile and email login/signup, required/optional/hidden name, optional/required/no mobile password, email confirmation, recovery, remembered login and automatic code submission. The setup wizard loads these same settings. JSON export/import includes them.

Generated email is off by default. When enabled it applies only to new mobile accounts. Patterns support {mobile}, {domain} (the current site's hostname without www) and {random}, for example {mobile}@{domain} or user-{mobile}@members.example.com. Use {mobile} or {random} in the local part. Collisions receive a unique suffix; existing accounts and real emails are never overwritten or linked by the generated address.

Generated addresses are marked placeholders. While the plugin is active, email login and password recovery cannot use them, and WordPress mail recipients matching them are suppressed. Replacing the account email with a real address restores normal email handling. Disabling email confirmation affects new email signups; previously pending accounts must still confirm ownership.

== External services ==

SMS.ir (https://sms.ir/) receives phone numbers and template parameters to send SMS messages. Both dashboards can query account credit with the connection-check button; the mobile plugin also displays cached credit. No request is sent until configured. Consult SMS.ir for service terms and privacy practices.

== Frequently Asked Questions ==

= Does this support international phone numbers? =
No. This version supports Iranian mobile numbers and Persian UI.

= Does it support Checkout Blocks? =
The OTP form and optional email setting support classic checkout only. Use My Account or password login with block checkout.

== Upgrade Notice ==

= 1.1.0 =
Security and reliability update. Request a fresh OTP after upgrading. Existing accounts must have verified mobile metadata; billing phone alone no longer grants login.

== Screenshots ==

1. تنظیمات ورود و ثبت‌نام
2. راه‌اندازی با تنظیمات فعلی
3. ورود و ثبت‌نام با موبایل یا ایمیل
4. ورود با رمز عبور
5. ثبت‌نام با ایمیل
6. بازیابی رمز عبور
7. فرم تنو تیره
8. پنل در حالت تیره

== Changelog ==

= 1.8.1 =
* Fix filled button hover/pressed contrast and disabled states in light and dark mode.
* Introduce keyboard-accessible dropdowns and a Jalali log calendar with English digits, preserving native form values and ISO filtering.
* Refine product accents, navigation, notices, saved-key management, help accordions and settings transfer.
* Add short interaction animations with reduced-motion support and responsive browser regression coverage.
* Improve front-form hover/focus colors and rename the toolbar credit label.

= 1.8.0 =
* Unify mobile/email entry: SMS verification for mobile, password login for existing emails, and configurable signup for new users.
* Add admin and wizard controls for login/signup methods, name collection, mobile password requirements, email confirmation, recovery, remembered sessions and automatic OTP submission.
* Add opt-in generated emails for new mobile accounts with configurable tokens, collision isolation and placeholder mail/recovery protection.
* Redesign compact light/dark forms with clearer Persian labels, accessible password visibility, action feedback and reduced-motion support.
* Improve compact admin readability and refresh bundled screenshots. Include new flow settings in validated JSON export/import.
* Validate authentication and configuration on Persian WordPress, including WooCommerce and standalone flows, replay protection and server-side policy enforcement.

= 1.7.0 =
* Persian plugin name, refreshed admin interface with light/dark/system display modes, and local plugin banners, icons and screenshots.
* Add Teno light and dark form presets.


= 1.6.3 =
* Shorten Persian login, signup and password recovery copy and remove redundant instructions.

= 1.6.2 =
* Simplify Persian dashboard labels and remove redundant promotional text.

= 1.6.1 =
* Official Tenoweb logo and tenoweb.com branding links across dashboards and setup.
* Plugin information points to Tenoweb; GitHub remains the update source.

= 1.6.0 =
* Add a lightweight first-activation setup wizard with Skip, repeat setup from the dashboard, current-setting prefills and save-only-at-finish behavior.
* Add validated JSON settings export/import with credential/local-reference exclusion, preview confirmation, stale-preview rejection, per-user expiring previews, nonce and capability checks.
* Add four login themes, custom colors, width, radius, font, shadow and media-library logo settings with live preview and contrast feedback.
* Apply appearance settings consistently to SMS, password, signup and recovery forms; keep mobile layouts responsive.

= 1.5.0 =
* Standalone WordPress SMS authentication with optional WooCommerce integration, built-in login page and shortcode.
* Matching mobile-friendly password recovery, reset and email-signup screens.
* Admin-controlled customer password authentication and email signup with server-side enforcement.
* Independent blue Login/Signup dashboard, menu, toolbar item and widget.

= 1.4.1 =
* Keep customer password login and recovery on WooCommerce pages without linking to wp-login.php.
* Add a responsive password form using WooCommerce authentication, extension hooks and safe account/checkout returns.

= 1.4.0 =
* Redesigned responsive customer login with English digits, large touch targets, SMS autofill and paste.
* Clear validation, loading states, connection retry, expiry and resend feedback.
* Classic checkout logins return to checkout; signed-in customers no longer see the login form.
* Scoped styles and configurable colors with a locally bundled Persian font.

= 1.3.2 =
* Use English digits consistently in dashboard counters, pagination, credit, previews, help text and validation messages.
* Keep accepting Persian and Arabic digits in phone numbers, OTP entry and supported searches.

= 1.3.1 =
* Fix Check again: invalidate release metadata before WordPress checks plugins, and reset its recent-check throttle without removing other plugin results.

= 1.3.0 =
* Custom Persian RTL dashboard with scoped styles, bundled Vazirmatn typography and responsive navigation.
* Independent Tenoweb menu or shared navigation when both companion plugins are active.
* Saved-key connection check, protected credential controls and accessible confirmation dialogs.
* Searchable, date-filtered activity reports with masked CSV export.
* Clear save/discard feedback, contextual help and improved configuration workflows.
* Server-managed API keys no longer copied into the database during settings saves.

= 1.2.1 =
* Maintenance release published through the tested local release process.
* Supports testing the native WordPress upgrade from 1.2.0.

= 1.2.0 =
* Native WordPress updates and release details from public GitHub releases.

= 1.1.0 =
* Hardened request and settings validation, SMS transport and cleanup.
* Added regression tests, CI, public documentation and reproducible release packaging.

= 1.0.0 =
* Initial version.

== Updates ==

Upload version 1.2.0 once to enable update discovery. Keep the plugin active. Future stable GitHub releases appear in Plugins and Dashboard > Updates. GitHub receives the server IP and public repository requests, with no SMS credentials or customer data. Metadata is cached for six hours; Dashboard > Updates > Check again clears that cache. Publishing source commits alone does not publish an update.

== Bundled font ==

Vazirmatn v33.003 by Saber Rastikerdar and contributors, distributed under the SIL Open Font License 1.1. License: assets/fonts/OFL.txt. Font is served locally, without third-party font requests.
