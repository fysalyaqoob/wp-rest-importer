=== RestPull – REST API Content Importer ===
Contributors: fysalyaqoob
Tags: rest api, importer, migration, gutenberg, content
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import posts, pages, custom post types, media, taxonomies, SEO meta, and authors from any public WordPress site via the REST API.

== Description ==

RestPull – REST API Content Importer copies posts, pages, and custom post types from any reachable WordPress site using the built-in WordPress REST API.

Built by [Faisal Yaqoob](https://www.fysalyaqoob.com/), it is designed for clean site migrations, staging-to-production content syncs, and selective single-page imports without XML export limits.

= Key Features =

* **Full-Site or Slug-Based Imports:** Pull an entire site or paste specific post/page slugs (or URLs) to import only what you need.
* **Duplicate Handling:** Choose between Overwrite, New Only (skip existing), or Update Only modes.
* **Smart Filters:** Filter remote content by published date range, modified date (incremental sync), category slug, post status, or custom post type REST base.
* **Background Processing:** Run large imports via WP-Cron or Action Scheduler so you can close the browser tab safely.
* **Database-Backed Queue & CSV Logs:** Queue and progress logs live in custom database tables instead of bloating `wp_options`, with one-click CSV log export.
* **Gutenberg & Media Sideloading:** Detects raw Gutenberg blocks (with optional Application Password authentication), sideloads images/files into the local Media Library, and rewrites internal links.
* **SEO & ACF Metadata:** Transfers Yoast SEO / Rank Math titles, meta descriptions, Open Graph images, page templates, and allowlisted custom/ACF fields.
* **Author Reassignment Tool:** Scan imported posts and match original authors to local WordPress users by login name.
* **Developer Hooks:** Customize imports with `wpresti_skip_item`, `wpresti_before_import_item`, `wpresti_after_import_item`, `wpresti_item_data`, `wpresti_rest_query_args`, and `wpresti_import_meta_key`.

= External Services & Data Requests =

This plugin connects only to the remote WordPress site URL that you explicitly enter in **Tools -> WP REST Importer** in order to fetch REST API content (`wp-json/wp/v2/...`) and download referenced media files during an import. No data is sent to the plugin author or any third-party analytics service.

== Installation ==

1. Upload the `wp-rest-importer` folder to `/wp-content/plugins/`, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Tools -> WP REST Importer**.
4. Enter the source WordPress site URL and click **Test Connection**, then configure your options and click **Start Import**.

== Frequently Asked Questions ==

= Do I need an Application Password on the source site? =

No for public posts and pages. However, providing an Application Password from the source site (Users -> Profile) allows fetching raw Gutenberg block markup and draft/private posts.

= Does this plugin remove its data when uninstalled? =

Yes. Uninstalling the plugin via the WordPress Plugins screen runs `uninstall.php` and removes its custom queue/log tables, options, transients, and scheduled cron hooks.

= Can I import custom post types? =

Yes. Enter the custom post type's REST base (for example, `portfolio`) under Filters, and optionally map it to a local post type under "Save on this site as".

== Changelog ==

= 1.1.2 =
* Renamed plugin display name to "RestPull – REST API Content Importer" for WordPress.org trademark and naming guideline compliance.

= 1.1.1 =
* Fixed PHP 7.4 compatibility in slug normalization (`strpos` instead of PHP 8-only `str_contains`).
* Fixed author reassignment pagination so matching posts are never skipped across batches.
* Fixed default private meta allowlist wildcards (`_yoast_*`, `rank_math_*`, `_acf_*`).
* Hardened serialized meta handling (`allowed_classes => false`), URL scheme validation, and CSV export formula neutralization.
* Removed non-standard update-check filters and added WordPress.org `readme.txt` and `LICENSE`.

= 1.1.0 =
* Added background processing via WP-Cron / Action Scheduler, dry-run mode, and custom queue tables.

= 1.0.0 =
* Initial release.
