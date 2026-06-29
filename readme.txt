=== GDPR Compatible Spam Protection ===
Contributors: finland93
Tags: spam, turnstile, captcha, honeypot, gdpr
Requires at least: 5.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookieless, GDPR-friendly spam protection for comments, login, registration, lost password and WooCommerce using Cloudflare Turnstile and a honeypot.

== Description ==

GDPR Compatible Spam Protection blocks automated spam without setting tracking cookies and without requiring a consent banner. It combines Cloudflare Turnstile (a privacy-focused, cookieless CAPTCHA alternative) with a classic honeypot field.

= Features =

* Protect the comment form, login, registration, lost-password and WooCommerce login/registration forms.
* Cookieless honeypot field for comments — works even without Turnstile keys.
* Optionally remove the website (URL) field from comments to cut backlink spam.
* Skip Turnstile for logged-in users on comments.
* Choose the Turnstile widget theme (auto / light / dark) and language.
* "Fail open" option: when Cloudflare is unreachable, let submissions through to moderation instead of blocking them.
* Lockout safety: define `GDPR_CSP_DISABLE_LOGIN` as `true` in `wp-config.php` to switch off login/registration protection from outside the dashboard.

= Why "GDPR compatible"? =

Cloudflare Turnstile does not use tracking cookies or cross-site behavioural profiling to tell humans from bots, so in most setups it does not require prior cookie consent. You remain the data controller — review the external-service details below and your own privacy policy.

== External services ==

This plugin relies on **Cloudflare Turnstile**, a third-party bot-detection service, to verify that form submissions are made by a human. This is required for the Turnstile protection to function.

When Turnstile protection is enabled (i.e. you have entered Turnstile keys and ticked at least one form), the plugin:

* Loads the Turnstile widget script from `https://challenges.cloudflare.com` on pages that display a protected form (comments, login, registration, lost password, and WooCommerce login/registration). This is necessary because Turnstile is a live service and its script cannot be bundled with the plugin.
* On submission of a protected form, sends the Turnstile response token, your site's Turnstile **secret key**, and the visitor's **IP address** to `https://challenges.cloudflare.com/turnstile/v0/siteverify` to validate the challenge.

The plugin itself stores no personal data and sets no cookies. The honeypot and the comment URL-field removal work locally and do not contact any external service.

Cloudflare Turnstile is provided by Cloudflare, Inc. Please review their terms and privacy policy:

* Terms of Service: https://www.cloudflare.com/website-terms/
* Privacy Policy: https://www.cloudflare.com/privacypolicy/

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` and activate it, or install it from the Plugins screen.
2. Create a free Turnstile site at https://dash.cloudflare.com/?to=/:account/turnstile and copy your **Site Key** and **Secret Key**.
3. Go to **Settings → GDPR Spam Protection**, paste the keys, and choose which forms to protect.

The honeypot for comments works immediately, even before you add any keys.

== Frequently Asked Questions ==

= Do I need a cookie-consent banner for this plugin? =

The plugin sets no cookies of its own, and Cloudflare Turnstile is designed to be cookieless. You are still the data controller, so review the External Services section above and your local requirements.

= Does it work without Cloudflare keys? =

Yes — the honeypot field and the option to remove the comment URL field work without any keys. Turnstile-based protection for login, registration, etc. requires Site and Secret keys.

= What happens if Cloudflare is unreachable? =

With "Fail open" enabled (the default), submissions are allowed through to normal moderation so visitors are never locked out. Disable it to block submissions when verification can't be completed.

= How do I recover if I lock myself out of login? =

Add `define( 'GDPR_CSP_DISABLE_LOGIN', true );` to your `wp-config.php` to disable login/registration protection.

== Changelog ==

= 1.0 =
* Initial release.
