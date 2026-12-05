[![Tenoweb](assets/brand/tenoweb-horizontal-brand-on-light.svg)](https://tenoweb.com/)

# ورود پیامکی تنو

SMS.ir one-time-code customer login with Persian UI and Iranian mobile-number normalization.

Version **1.8.0** · GPL-2.0-or-later · PHP 7.4+ · WordPress 6.5+ · WooCommerce optional.

## Install

The customer form uses a responsive Persian RTL layout with English digits, a single SMS-autofill code field, clear validation, expiry/resend countdowns and connection recovery. Automatic verification is configurable; the explicit submit button supports manual verification and retry. Password login is configurable. Classic-checkout logins return to checkout; My Account logins return to My Account unless the existing redirect filter overrides the destination.

Styles are scoped to `form.tenoweb-mobile`. The bundled font is served locally. To match a store's brand, add CSS such as:

```css
.tenoweb-mobile {
  --tenoweb-login-accent: #126c52;
  --tenoweb-login-ink: #152c4b;
  --tenoweb-login-surface: #ffffff;
}
```

The page's surrounding header, title and layout still come from the active theme. The OTP form continues to support My Account and classic checkout; this release does not add Checkout Blocks support.

Download the installable ZIP from this repository's Releases, then use **WordPress → Plugins → Add New → Upload Plugin**. WooCommerce is optional for Login/Signup. The two Tenoweb plugins work independently and can also share one SMS.ir API key.

Build locally with `python scripts/build.py`; upload the generated ZIP from `dist/`. GitHub's automatic source ZIP includes development files and is not the recommended install package.

## Configuration and migration

Open **ورود پیامکی تنو** in the WordPress admin. Set an approved SMS.ir template ID and its parameter name (default `CODE`). Configure rate limits and logging for your traffic. The SMS form needs the API key and an approved template. Password settings are independent of SMS credentials.

The plugin replaces **My Account and classic checkout** login templates. Checkout Blocks do not render this OTP form; block checkout compatibility is explicitly marked false. The unified entry offers email/password authentication only when enabled. The optional email requirement setting affects classic checkout only. New mobile accounts can optionally receive a marked placeholder address using patterns such as `{mobile}@{domain}`. Placeholders cannot receive WordPress email or password-reset links while this plugin is active. Real email addresses can be added later. Existing customers are not backfilled.

Version 1.1.0 resolves existing accounts only through `tenoweb_verified_mobile`. It never authenticates an account from editable `billing_phone` data. Accounts successfully verified by version 1.0.0 already have this metadata. Other existing customers must use password login; an administrator may link a phone only after independently verifying ownership and checking for duplicate links. No bulk migration from billing details is performed. OTP login is restricted to non-privileged customer/subscriber accounts.

Upgrading invalidates pending plaintext OTPs from 1.0.0: request a fresh code. Codes rotate on resend, while the original ten-minute expiry and attempt count are retained. Only an HMAC hash is stored. Sessions expire after 24 hours; new sessions are limited to 100 per direct client IP per hour. Up to 20 active numbers are retained per session. Successful login consumes the session before authentication hooks.

`tenoweb_mobile_login_redirect` filters the successful login destination; WordPress validates the URL and falls back to the configured account/login page. Verified phone metadata, WordPress users and authentication sessions are preserved on uninstall; administrators should remove customer personal data through their account/privacy workflows.

## Authentication policies

The login/signup settings and setup wizard expose mobile/email method switches, separate signup switches, required/optional/hidden names, optional/required/disabled mobile passwords, email confirmation, recovery, remembered sessions and OTP auto-submit. Disabling customer passwords also disables mobile password collection. At least one login method must remain enabled. Email confirmation defaults to enabled; previously pending accounts must still confirm even if the setting changes.

Generated emails default to off. Patterns support `{mobile}`, `{domain}` and `{random}`; at least mobile or random must occur before `@`. The domain token follows the destination site when settings are imported. Collisions receive a unique suffix and never link accounts. Settings transfer includes these policies, without user data or API keys.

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

### Publishing the next update (automated)

1. Increase the plugin header version and `readme.txt` stable tag, then add a matching `CHANGELOG.md` entry. Update requirements and documentation as needed.
2. Commit and push those changes to `main`.
3. Tag that commit and push the tag. For example, for the next patch release:

```sh
git tag -a v1.3.0 -m "Release 1.3.0"
git push origin v1.3.0
```

The **Publish release** workflow checks the versions, runs all PHP/JavaScript tests across PHP 7.4, 8.1, 8.3, 8.4 and 8.5, builds the ZIP/update manifest/checksums, uploads them to a draft, verifies the uploads, then publishes the release. WordPress sites with the updater can then discover it. You do not create the release or upload assets manually, and no personal access token or extra secret is needed: the publishing job uses GitHub's built-in token with repository-content write permission.

Only stable `vMAJOR.MINOR.PATCH` tags are accepted. A failed test or mismatched version stops publication. The pipeline tests and publishes the same commit, checks the remote tag has not moved, and never overwrites a published version. Interrupted uploads stay in a draft; rerun the workflow to replace its generated draft assets and finish. You can also use **Actions → Publish release → Run workflow**, enter an existing tag, and optionally select **dry_run** to test without publishing. The selected tag must contain the release scripts; older tags created before this automation will not work.

To validate packaging locally without publishing, run `python scripts/release.py --tag vVERSION --prepare-only`. GitHub Actions must be enabled and the account billing lock reported during setup must be resolved. These workflows cannot execute while GitHub refuses to start jobs. Existing public releases and website update downloads are independent of that Actions restriction.

### Publishing without GitHub Actions

If hosted Actions are unavailable, publish directly from your computer. After updating the plugin version, readme stable tag and changelog, **commit your changes on `main`**. Then run this in the repository:

```powershell
py -3 scripts/publish_local.py --tag v1.3.0
```

On macOS/Linux use `python3` instead of `py -3`. Choose the actual new version; do not reuse an existing release. This one command validates the versions, lints PHP, runs the installed PHP/Node.js tests and Python release tests, creates an annotated tag, atomically pushes `main` and the tag, builds/verifies assets and publishes through the GitHub API. It does not need an Actions runner. It tests your locally installed PHP version rather than the hosted PHP matrix, and records that distinction in the release notes.

Requirements: Python 3, PHP, Node.js, Git, and write access to this repository. Authentication uses `GH_TOKEN`/`GITHUB_TOKEN` if supplied, otherwise an existing GitHub CLI login or Git Credential Manager entry. Tokens are never written to files or printed by the publisher. Origin must point to this repository, and the working tree must be clean. Ordinary GitHub repository/release access must remain available; this method does not remove a billing lock or override repository access restrictions.

Local tags include `Tenoweb-Publisher: local`. The hosted release workflow skips automatic publication for these tags to avoid two publishers racing. Retry the same local command if an upload is interrupted; it can finish its unpublished draft and will never overwrite a public release. You can explicitly use a manual Actions dispatch if you later choose to complete a local tag on a hosted runner.

To validate without signing in, pushing, tagging or publishing:

```powershell
py -3 scripts/publish_local.py --tag v1.3.0 --dry-run
```

Use the version currently declared in the plugin for a dry run. Existing WordPress update discovery continues using the same public GitHub releases regardless of which publishing method created them.


## Admin dashboard (1.3.0)

Open **Tenoweb** in WordPress administration. Each plugin provides a standalone panel; activating both adds companion navigation under the same menu. These pages use their own scoped UI styles and local Vazirmatn font, while retaining WordPress capabilities, nonces and Settings API handling.

Save credentials before using **Check connection**. This checks SMS.ir account credit without sending an SMS. Keys supplied through `TENOWEB_SMS_API_KEY` are read-only in the dashboard. Saved keys are never placed back into the password field.

Activity reports show the last 200 retained events. Search, date and event/recipient filters affect the displayed rows; CSV exports all retained rows with masked numbers. Disabling logging deletes the retained report after confirmation. Dates use the WordPress site timezone and Gregorian calendar. Order acceptance is not a delivery receipt.

The mobile panel includes code-length preview and editable rate-limit presets. The order panel includes separate customer/team rules, parameter mapping, copy-from-customer, preview without sending, and a ten-parameter limit.


### Updating from 1.2.x or 1.3.0

Older updaters cleared their metadata cache after WordPress checked plugins. If Check again shows nothing, wait at least one minute on the Updates screen and click it again. If the update remains unavailable, upload the latest installable ZIP through Plugins → Add New → Upload Plugin and choose to replace the installed version. Do not delete the plugin first. Version 1.3.1 fixes the manual-check ordering for future updates. Host access to WordPress.org and GitHub is still required for online update discovery.


## Authentication settings and standalone use

Open **ورود پیامکی تنو → ورود و ثبت‌نام**:

- **ورود و بازیابی با رمز عبور** controls customer/subscriber password authentication and password recovery. It defaults to enabled to preserve existing installations. Turning it off hides the forms and rejects password authentication and reset requests server-side, including standard WordPress/WooCommerce customer login. Existing sessions are not revoked. Administrative/editorial accounts retain their normal WordPress login; this customer form never authenticates privileged accounts.
- **ثبت‌نام با ایمیل و رمز عبور** is off by default and requires password login. The user supplies a username and email, receives a WordPress reset link, then chooses a password of at least 12 characters. New accounts use the `subscriber` role without WooCommerce or `customer` with it, never the site's configurable default role. Turning it off rejects standard registration hooks as well as this signup form; SMS signup remains available.
- **برگه ورود اختصاصی** optionally selects a published page containing `[teno_sms_login]`. Otherwise the plugin uses WooCommerce My Account when available, or its built-in `/?tenoweb_auth=1` page. The dashboard provides the actual link. Do not select a page without the shortcode.

The built-in page and shortcode provide SMS login/signup, optional password login/signup, recovery, new-password entry and signed-in/logout states. No WooCommerce classes or functions are required for these standalone flows. WooCommerce integration retains My Account, classic checkout returns and carts. Orders SMS remains a WooCommerce plugin.

Recovery uses WordPress's expiring, single-use reset keys. Customer links never reveal `wp-login.php`. Form POSTs use a WordPress nonce and a browser-bound HttpOnly/SameSite cookie. Password attempts are limited to 10 per direct IP and 20 per submitted identity per 15 minutes; recovery/signup/reset each allow 5 per IP in that interval. Database locks serialize related requests. Unknown recovery and signup identities receive a generic result. Email delivery uses the site's WordPress mail configuration; configure and test SMTP on the target site. SMS-only accounts without an email must use SMS login to recover access.

Exclude the configured login page, My Account and `tenoweb_auth` URLs from full-page caching. Core authentication/registration/reset validation and WooCommerce login-form/error hooks are retained; validate any third-party CAPTCHA, membership and hidden-login plugin on staging. No broad login-URL override or custom password hashing is installed.

## Independent dashboards

Login/Signup has its own blue top-level menu, dashboard and credit item. Orders SMS has a separate teal menu/dashboard and credit item. The SMS.ir credential and cached balance remain shared when both plugins are installed; templates, policies and logs remain separate. Login settings require `manage_options`; Orders SMS settings use `manage_woocommerce`.

## Setup wizard and portable settings

The first single-site activation of a fresh installation opens a lightweight setup wizard. Bulk/network activation does not force a redirect. Existing installations are not interrupted during an upgrade. Use **راه‌اندازی گام‌به‌گام** in the dashboard to run setup at any time. All steps read the current saved configuration; a saved API key is represented by its saved status, never displayed. Back/Next navigation does not save anything. **فعلاً رد کردن** discards unsaved edits after confirmation; final Save applies the normal settings validation. Reactivation does not restart a skipped/completed wizard.

Use **خروجی / ورود تنظیمات** to download a JSON file or import one from the same plugin. Exports omit API keys, users, logs, login-page IDs and logo attachment IDs. The destination's API key and local references are preserved. Order exports include configured team recipient numbers, so treat exported files as private configuration. Imports accept files up to 256 KiB, validate the schema and ranges, and show current/new values before confirmation. Missing top-level settings are retained; imported rule sets replace the applicable registered-status configuration. Custom order statuses must exist at the destination before importing. If settings change after preview, upload the file again instead of overwriting newer edits. Preview data expires after 15 minutes and is restricted to the current administrator. Download the current settings before importing; disabling logging retains the existing plugin behavior of deleting its stored logs.

## Login appearance

Open **ظاهر فرم** in settings or in the wizard. Choose Blue, Jade, Graphite or Plum, then optionally customize accent/text/help/background/border colors, maximum width (320–560 px), corner radius (0–28 px), local Vazirmatn/system font, shadow and a logo from the media library. Presets update the color palette while preserving layout/logo choices. The preview updates without sending SMS and reports insufficient text/button contrast. Save to apply the appearance consistently to SMS, password, signup and recovery screens. Forms shrink to the available mobile width. Theme settings contain no arbitrary CSS or scripts; appearance variables are applied inline, so custom stylesheet overrides may need higher priority. Logos and selected login pages are site-specific and intentionally excluded from portable exports.

## Screenshots

Captured in Persian WordPress (`fa_IR`, RTL) using local demonstration settings.

![تنظیمات ورود و اتصال پیامکی](assets/media/screenshot-1.png)

![راه‌اندازی و انتخاب ظاهر فرم](assets/media/screenshot-2.png)

![ورود و ثبت‌نام با موبایل](assets/media/screenshot-3.png)

![ورود با رمز عبور](assets/media/screenshot-4.png)

![ثبت‌نام با ایمیل](assets/media/screenshot-5.png)

![بازیابی رمز عبور](assets/media/screenshot-6.png)

![فرم تنو تیره](assets/media/screenshot-7.png)

![پنل تیره](assets/media/screenshot-8.png)

## Display modes

Use روشن / تیره / سیستم in the panel header. The browser remembers this display preference across both Teno panels; it does not change website settings.

In ظاهر فرم (also available during setup), choose تنو روشن or تنو تیره and save. This applies to OTP, password login, signup and recovery; existing appearance settings remain unchanged until saved.
