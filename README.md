# Tenoweb Mobile Login for WooCommerce

SMS.ir one-time-code customer login with Persian UI and Iranian mobile-number normalization.

Version **1.2.0** · GPL-2.0-or-later · PHP 7.4+ · WordPress 6.5+ · WooCommerce required.

## Install

Download the installable ZIP from this repository's Releases, then use **WordPress → Plugins → Add New → Upload Plugin**. Activate WooCommerce first. The two Tenoweb plugins work independently and can also share one SMS.ir API key.

Build locally with `python scripts/build.py`; upload the generated ZIP from `dist/`. GitHub's automatic source ZIP includes development files and is not the recommended install package.

## Configuration and migration

Open **ورود با موبایل** in the WordPress admin. Set an approved SMS.ir template ID and its parameter name (default `CODE`). Configure rate limits and logging for your traffic. Until credentials and a template are configured, WooCommerce's original login templates remain available.

The plugin replaces **My Account and classic checkout** login templates. Checkout Blocks do not render this OTP form; block checkout compatibility is explicitly marked false. A password-login link remains available. The optional email requirement setting affects classic checkout only. New OTP customers have no email address, so email-dependent extensions need separate validation.

Version 1.1.0 resolves existing accounts only through `tenoweb_verified_mobile`. It never authenticates an account from editable `billing_phone` data. Accounts successfully verified by version 1.0.0 already have this metadata. Other existing customers must use password login; an administrator may link a phone only after independently verifying ownership and checking for duplicate links. No bulk migration from billing details is performed. Privileged and non-customer accounts cannot use OTP login.

Upgrading invalidates pending plaintext OTPs from 1.0.0: request a fresh code. Codes rotate on resend, while the original ten-minute expiry and attempt count are retained. Only an HMAC hash is stored. Sessions expire after 24 hours; new sessions are limited to 100 per direct client IP per hour. Up to 20 active numbers are retained per session. Successful login consumes the session before authentication hooks.

`tenoweb_mobile_login_redirect` filters the successful login destination; WordPress validates the URL and falls back to My Account. Verified phone metadata, WordPress users and authentication sessions are preserved on uninstall; administrators should remove customer personal data through their account/privacy workflows.

## Credentials and privacy

Set the shared API key in either plugin's settings, or define `TENOWEB_SMS_API_KEY` in server-managed `wp-config.php`. The constant takes precedence over database settings. Never commit the real value. Clearing the database key affects both plugins; it does not override the constant.

SMS.ir receives the destination phone and configured template parameters over HTTPS. This requires an SMS.ir account, credit, an API key and approved verification templates. Review [SMS.ir](https://sms.ir/) terms and privacy practices and disclose this service in the site's privacy policy. Requests disable HTTP redirects to avoid forwarding credentials and bound response size to 64 KiB. No analytics or telemetry are sent by this plugin.

Uninstall removes the shared key only when the companion plugin has no stored settings. Site-specific options are cleaned across multisite; customer accounts are preserved. Multisite/network deployment still requires staging validation.

## Validation and support scope

Fast PHP/JavaScript regression tests and PHP syntax checks are included; run `php scripts/test.php`. CI runs the regression suite on PHP 7.4, 8.1, 8.3, 8.4 and 8.5. Local validation used PHP 8.3.33, WordPress 7.1.5 and WooCommerce 11.3.1 with the SQLite integration test backend. Real MySQL/MariaDB, persistent object caches, multisite, themes, payment gateways and live SMS delivery require staging acceptance testing. PHP 7.4 is a syntax compatibility floor, not a recommendation to deploy an unsupported runtime.

This release targets Persian-language stores using Iranian `09xxxxxxxxx` numbers and SMS.ir. It is not a multi-provider or international-number plugin. See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md).

## Native WordPress updates

Install **1.2.0 once manually** over your existing version. Keep the plugin active. Subsequent stable GitHub releases appear in **Plugins → Installed Plugins** with WordPress's normal **Update now** button and **View version details** dialog. WordPress's optional automatic-update setting remains under the administrator's control; the plugin never turns it on itself.

WordPress checks on its usual update schedule. Release metadata is cached for six hours (failed requests for 15 minutes). To check immediately, use **Dashboard → Updates → Check again**. An inactive plugin cannot run its embedded GitHub updater. No GitHub token or additional updater plugin is required. The site must reach api.github.com, github.com and GitHub's release download hosts; shared hosting may hit GitHub's anonymous API rate limit. Existing installs before 1.2.0 cannot discover this first updater release automatically.

The public GitHub service receives the server IP and repository/asset requests for update discovery and downloads. SMS credentials, phone numbers and site/customer data are not included. Release notes are escaped, and packages are accepted only from this plugin's own release assets. See [WordPress's update hook](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/).

### Publishing the next update

1. Increase the plugin header version and readme stable tag; update the changelog and requirements.
2. Run `php scripts/test.php`, then `python scripts/build.py`.
3. Push the code and create a GitHub **stable release** tagged `vVERSION` on that commit. Upload the generated `tenoweb-mobile-login-VERSION.zip` and `tenoweb-mobile-login-update.json` from `dist/` as release assets. Publish the release only after both assets are uploaded. Use the packaged ZIP, not GitHub's automatic source archive.
4. Update metadata must match the release version and slug. Drafts, prereleases, missing/mismatched assets, and malformed manifests are ignored. WordPress compares versions and checks PHP/WordPress requirements before installation.

Pushing a commit or tag alone does not create an update. The release manifest is generated from the plugin headers so future minimum requirements can change safely. Do not edit an already published version's assets; publish a new version instead.
