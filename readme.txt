=== Umbral Anti-Spam ===
Contributors: jmdesarrollo
Tags: captcha, anti-spam, contact form 7, comments, registration
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reduce spam in Contact Form 7, guest comments, registrations and password reset requests with a free visual or audio CAPTCHA.

== Description ==

Umbral Anti-Spam checks a visitor’s answer before WordPress accepts a comment, creates an account or sends a contact message. You choose which forms need a check. If spam is filling your contact inbox, you can start with Contact Form 7 and leave the rest of your site as it is.

Visitors enter five digits by looking for the shape shown in the instructions or listening to a recording. They can use a keyboard or a touchscreen and switch between English, Spanish and Catalan. [Try both options without an account](https://umbral.programador-web.com/en/#prueba).

= Choose what to protect =

* **Contact Form 7** — Use one pair of keys for all your contact forms. There is no need to edit each form.
* **Guest comments** — Check comments from visitors who are signed out, including anonymous submissions through the REST API.
* **Registration** — Check the standard WordPress registration form before a new account is created.
* **Password reset requests** — Check the standard lost password form before WordPress sends a reset email.

**All four protections are free** and off by default. You need a free Umbral account to get your keys. Your visitors do not need an account. Each successful check gives the visitor a single-use token that expires after 90 seconds.

= External services =

[Umbral by Programador Web](https://umbral.programador-web.com/en/) generates and verifies the challenges on its servers. To set up an integration, you provide your email address, your site’s HTTPS origin and a name for the form.

When a protected form appears, the visitor’s browser loads a script and a frame from umbral.programador-web.com. Umbral receives the visitor’s IP address, the public site ID, the language, the challenge response and verification data.

To detect automation, the browser summarises changes in pointer speed and direction inside the CAPTCHA, how quickly the digits are entered and whether it recognises the actions as user input. Exact pointer positions and individual keystroke timings stay in the browser. Umbral discards the summaries after the check and may request a second challenge.

On submission, WordPress sends the public site ID, private key and token to Umbral’s `/api/siteverify` endpoint over HTTPS. **The visitor’s message and email address stay out of this request.** WordPress checks the result and the HTTPS origin before accepting the submission. A failed check or an outage blocks the submission.

Read the [Umbral privacy notice](https://umbral.programador-web.com/en/privacidad.html) and explain how you use the service in your site’s privacy policy before enabling protection.

== Installation ==

You need HTTPS, PHP 8.1 or later with Sodium and a browser with JavaScript enabled.

1. Install and activate Umbral Anti-Spam. If you use the standalone Umbral plugin, keep your keys and deactivate it first. This edition stores its settings separately.
2. Open **Settings → Umbral** and check the HTTPS address shown for your site.
3. [Sign in to Umbral](https://umbral.programador-web.com/cuenta?lang=en) and create a different pair of keys for each protection you want to enable.
4. Paste the public and private keys into the matching section, enable protection and save your changes.
5. Clear page caches. In a private browser window, try each form once without completing the CAPTCHA and once with a correct answer.

== Frequently Asked Questions ==

= Do I need Umbral Pro? =

No. The free plan covers every form supported by the plugin. [Umbral Pro](https://umbral.programador-web.com/en/#planes) is an optional service that adds network risk signals to your server. It requires a separate PHP client and server configuration.

From **Settings → Umbral**, open [your Umbral account](https://umbral.programador-web.com/cuenta?lang=en&destino=pro) to buy or manage a Pro licence. Umbral checks your domain and the applicable VAT before payment. Each payment covers one domain for one month. You renew manually.

= Do I need to change my theme or edit Contact Form 7 templates? =

Umbral uses the standard WordPress form hooks and footer. It adds the check to Contact Form 7 automatically when you enable that option. Test payment and multi-step forms before using them on a live site.

= What if the CAPTCHA does not appear? =

Turn off protection for that form while you check your theme and clear caches. If your site uses a Content Security Policy, allow `https://umbral.programador-web.com` in `script-src` and `frame-src`.

= Does it protect login, checkout or custom forms? =

No. Registration and password reset protection apply to the standard forms on `wp-login.php`. On Multisite, you can protect guest comments and Contact Form 7 separately on each site.

= Can visitors submit comments through the REST API? =

With guest comment protection on, anonymous REST requests must include a valid token in the `pw-captcha-response` field of the request body. Umbral also blocks pingbacks and trackbacks without a valid token.

= How do I keep or remove my keys? =

Leave the private key blank to keep it for the same public key. The plugin encrypts private keys with Sodium using the WordPress authentication salt. If the salt changes, enter your keys again.

To remove both keys, turn off protection for that section, clear both fields and save. On Multisite, do this on each site before uninstalling. You can also revoke integrations in your Umbral account.

== Screenshots ==

1. A visitor can enter the five marked digits directly in a Contact Form 7 form.
2. Choose which forms to protect and add a separate pair of keys for each in Settings → Umbral.
3. Visitors can switch to audio and listen to the digits in English, Spanish or Catalan.

== Changelog ==

= 1.0.1 =
* Added links to buy or manage an optional Umbral Pro licence and updated the service address.

= 1.0.0 =
* Initial release with protection for guest comments, registration, password reset requests and Contact Form 7.

== Upgrade Notice ==

= 1.0.1 =
If you use a Content Security Policy, allow https://umbral.programador-web.com in script-src and frame-src before updating.
