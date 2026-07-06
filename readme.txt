=== Kipphard Request a Quote for WooCommerce ===
Contributors: kipphard
Tags: request a quote, woocommerce, b2b, quote, angebotsanfrage
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 0.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let B2B and wholesale customers add products to a quote list and submit a request — without exposing prices. Honest scope, clean UX.

== Description ==

**Kipphard Request a Quote for WooCommerce** is a lean plugin for B2B and wholesale shops that don't want to show public prices or need to handle individual quotes. Customers add products to a quote list and submit a request; you receive an email and an admin record.

**What this plugin does:**

* Adds a "Request a quote" button to product and shop pages (alongside or instead of the Add-to-Cart button)
* Session-based **quote list** (via WooCommerce Session) — products without prices, similar to a cart
* Quote request form rendered via the `[kipphard_request_a_quote]` shortcode: configurable fields (name, email, company, phone, message)
* Admin and customer **email notifications** on every submission
* Each request is saved as a custom post type (`kipphard_raq_quote`) in the WordPress admin
* Optional: hide prices site-wide via CSS
* Selectively enable the quote button for all products or specific categories only
* No external requests, no tracking — everything runs on your own server

**What this plugin does NOT do:**

This plugin does not replace a full quoting or CRM system. It is deliberately small: a button, a list, a form, a notification.

**Kipphard Request a Quote Pro** (separate plugin, [learn more](https://kipphard.com/products/angebotsanfrage)) adds advanced workflows: converting a submitted quote directly into a WooCommerce draft order, PDF quote documents, and fully custom form fields.


*Hinweis (DE): Dieses Plugin ermöglicht B2B- und Großhandels-Kunden, Produkte in eine Angebotsliste zu legen und eine Angebotsanfrage abzuschicken – ohne Preise preiszugeben. Die Benutzeroberfläche ist auf Deutsch verfügbar.*

== Installation ==

1. Upload the `kipphard-request-a-quote` folder to `/wp-content/plugins/`, or install it from the Plugins screen in your WordPress admin.
2. Activate the plugin. WooCommerce must be installed and active — the plugin will show a notice and deactivate itself if WooCommerce is missing.
3. Go to **WooCommerce → Request a Quote** and adjust settings (button label, which products, whether to hide prices).
4. Create a page, add the `[kipphard_request_a_quote]` shortcode to it, and link to that page from your menu or the button.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. WooCommerce is a hard dependency. The plugin shows an admin notice and deactivates itself if WooCommerce is not active.

= Can I change the button label? =

Yes. Go to **WooCommerce → Request a Quote → Button label** and enter any text you like.

= Can I hide prices? =

Yes. The "Hide prices" option suppresses `.price` elements via CSS across the storefront.

= Are requests saved? =

Yes. Every submitted request is stored as the custom post type `kipphard_raq_quote` in your WordPress admin, including all form fields and the product list.

= Does any data leave my server? =

No. All processing happens locally. No data is sent to any third party.

= Which shortcode do I use for the quote form? =

Place `[kipphard_request_a_quote]` on any page. It renders the quote list (items added by the customer) together with the submission form.

== Screenshots ==

1. Settings page in the WordPress admin (button label, category filter, price hiding).
2. "Request a quote" button on a product page.
3. The quote list and request form rendered by the `[request-a-quote]` shortcode.
4. A submitted quote request in the WordPress admin backend.

== Changelog ==

= 0.4.0 =
* Renamed to Kipphard Request a Quote for WooCommerce. All internal option/action/meta names and the shortcode ([kipphard_request_a_quote]) now use a unique plugin-specific prefix. The free version contains no license-gated code; quote-to-order conversion is available as a separate Pro plugin.


= 0.3.1 =
* Bottom-right toast notification for add/remove actions; appearance settings translatable in de_DE.

= 0.3.0 =
* Shared Kipphard design system (kip-ui) for a consistent, theme-safe look across the plugin UI.

= 0.2.0 =
* English source baseline; German (de_DE) translation added.

= 0.1.0 =
* Initial release.
* "Request a quote" button on product and shop pages (configurable per category).
* Session-based quote list via WooCommerce Session.
* `[request-a-quote]` shortcode: quote list + request form (name, email, company, phone, message).
* Custom post type `aga_quote` to store every submission in the admin.
* Admin and customer email notifications on submission.
* Optional price-hiding via CSS.
* No external dependencies, no tracking.

== Upgrade Notice ==

= 0.4.0 =
Renamed to Kipphard Request a Quote; unique prefixes; shortcode renamed.


= 0.3.1 =
Maintenance release. No database changes.
