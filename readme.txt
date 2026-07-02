=== Shigezone ShortURL for Woo/WP ===
Contributors: shigezone
Tags: woocommerce, slug, permalink, short url, sku
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.1.0-beta.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Safely shorten WooCommerce product URLs and WordPress post/page URLs. WooCommerce products can use SKU-based slugs.

== Description ==

Japanese admin screen translation is included. If the WordPress admin language is Japanese, the settings screen is shown in Japanese.


Shigezone ShortURL for Woo/WP shortens URLs by changing slugs.

For WooCommerce products, the target slug is based on the product SKU. If the SKU is empty, the plugin can optionally fill it with a fallback value such as p12345.

For normal WordPress posts/pages, the target slug is based on the post ID, such as p12345.

The plugin is designed to minimize risk:

* No existing URLs are changed just by activating the plugin.
* Auto-shortening is disabled by default.
* A Dry Run screen previews changes before applying them.
* Bulk operations are manual.
* Old URL paths changed by this plugin are stored and can be redirected to the current permalink with 301 redirects.

== Important URL Risk Notice ==

This plugin changes slugs. Changing slugs changes URLs.

This can affect SEO, bookmarks, social links, external links, printed QR codes, and cached pages. Back up your site before bulk operations.

The built-in redirect function only covers URLs changed by this plugin while redirect tracking is enabled. For advanced redirect management, use a dedicated free plugin such as Redirection and manually register important old-to-new URL pairs if needed.

== Installation ==

1. Upload the plugin ZIP from Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Go to Tools > Shigezone ShortURL.
4. Run Dry Run first.
5. Apply bulk changes only after confirming the preview.

== Frequently Asked Questions ==

= Does this require WooCommerce? =

No. It can shorten normal WordPress posts/pages without WooCommerce. WooCommerce-specific SKU features require WooCommerce.

= Does it change URLs immediately after activation? =

No. Existing content is not changed on activation. Auto-shortening is off by default.

= How are WooCommerce product URLs shortened? =

The product slug is changed to a cleaned SKU. Example: /product/6527q/

= What happens if SKU is empty? =

If enabled, the plugin can fill empty product SKU with prefix + product ID, such as p12345.

= How are old URLs handled? =

Before changing a slug, the plugin stores the old path and can redirect it to the current permalink with HTTP 301. This only covers URLs changed by this plugin.

= Should I still use a redirect plugin? =

For important production sites, yes. The built-in redirect is intentionally simple. A dedicated plugin such as Redirection gives better logs, import/export, regex rules, and 404 monitoring.

== Changelog ==

= 1.1.0 =
* Added Japanese translation for the admin settings and report screens.

= 1.0.0 =
* Initial release.
