=== Show Recaptcha Where Nedeed ===
Contributors: ermaldbilla
Donate link: https://paypal.me/akaicanbe
Tags: contact form 7, recaptcha, performance, privacy, spam
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Load Contact Form 7 reCAPTCHA v3 only on pages with a form: faster pages and no Google requests anywhere else.

== Description ==

Contact Form 7 loads the Google reCAPTCHA v3 scripts, and shows the reCAPTCHA badge, on every page of your site, even where there is no form.

Show Recaptcha Where Nedeed keeps reCAPTCHA only on the pages that actually contain a Contact Form 7 form. Everywhere else the scripts are not loaded at all.

**Benefits**

* Faster pages: fewer scripts and fewer third-party requests on pages without a form.
* Better privacy: visitors who never see a form make no requests to Google.
* No reCAPTCHA badge on pages where it is not needed.
* Spam protection stays fully active on your contact forms.

**Lightweight by design**

* One small PHP file, no CSS or JavaScript of its own.
* No tracking, no ads, no external calls, no database tables.
* Everything is removed when you delete the plugin.

**How it detects a form**

The plugin looks for the `[contact-form-7]` shortcode, the legacy `[contact-form]` shortcode and the Contact Form 7 block in the content of the current page, or of the posts listed on an archive page.

If your form is placed somewhere else (a widget, a theme template, a page builder that stores content outside the post), use the `srrw_page_has_cf7_form` filter described in the FAQ.

== Installation ==

1. Make sure Contact Form 7 is installed and active, with reCAPTCHA v3 configured in Contact > Integration.
2. Install the plugin from Plugins > Add New, or upload the `show-recaptcha-where-nedeed` folder to `/wp-content/plugins/`.
3. Activate the plugin.
4. Go to Settings > Show reCAPTCHA, check "Load reCAPTCHA only on pages with a Contact Form 7 form" and save.

== Frequently Asked Questions ==

= How do I turn the optimization on or off? =

Go to Settings > Show reCAPTCHA and check or uncheck the option. When it is unchecked, Contact Form 7 keeps its default behavior.

= Does it work with the Contact Form 7 block? =

Yes. Both the shortcode and the block are detected.

= My form is in a widget, footer or page builder and reCAPTCHA disappeared. What can I do? =

Tell the plugin that the page has a form with the `srrw_page_has_cf7_form` filter, for example in your theme's `functions.php`:

`add_filter( 'srrw_page_has_cf7_form', function ( $has_form ) { return $has_form || is_page( 'contact' ); } );`

To keep reCAPTCHA on every page, return `true`.

= Does it affect reCAPTCHA loaded by other plugins? =

No. Only the scripts enqueued by Contact Form 7 are removed.

= Does the plugin collect any data? =

No. It makes no external requests and stores a single option.

== Screenshots ==

1. The settings page under Settings > Show reCAPTCHA.

== Changelog ==

= 1.4.0 =
* Tested with WordPress 7.2 and PHP 8.3.
* New: detection of the Contact Form 7 block and the legacy `[contact-form]` shortcode.
* New: correct detection on archive pages and on the blog page.
* New: `srrw_page_has_cf7_form` filter for forms in widgets, templates or page builders.
* New: "Settings" link on the Plugins screen.
* New: `uninstall.php` removes all plugin options (multisite included).
* Fix: text domain now matches the plugin slug, so translations from translate.wordpress.org load.
* Fix: the donation link could be erased when saving the settings; it is now a fixed link.
* Fix: version numbers aligned between the plugin header and readme.
* Accessibility: page title, labeled checkbox with fieldset, legend and description linked through `aria-describedby`.
* Performance: removed the logo image from the settings page; the plugin ships no assets.
* Code: WordPress Coding Standards, modern `register_setting()` arguments, safer fallback dequeue.

= 1.3.1 =
* Confirmed compatibility with WordPress 6.8.3

= 1.2.2 =
* Bug fixing

= 1.2.1 =
* Code fixing for WordPress 6.6 release

= 1.2 =
* Code fixing

= 1.1 =
* Added admin settings page to enable or disable reCAPTCHA

= 1.0 =
* Initial release

== Upgrade Notice ==

= 1.4.0 =
Detects the CF7 block, works on archive pages, fixes translations and improves accessibility. Your existing setting is kept.
