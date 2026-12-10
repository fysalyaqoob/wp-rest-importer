=== RestPull – REST API Content Importer ===
Contributors: fysalyaqoob
Tags: rest api, importer, migration, gutenberg, content
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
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

This plugin connects only to the remote WordPress site URL that you explicitly enter in **Tools -> RestPull Importer** in order to fetch REST API content (`wp-json/wp/v2/...`) and download referenced media files during an import. No data is sent to the plugin author or any third-party analytics service.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install the plugin directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Tools -> RestPull Importer**.
4. Enter the source WordPress site URL and click **Test Connection**, then configure your options and click **Start Import**.

== Frequently Asked Questions ==

= Do I need an Application Password on the source site? =

No for public posts and pages. However, providing an Application Password from the source site (Users -> Profile) allows fetching raw Gutenberg block markup and draft/private posts.

= Does this plugin remove its data when uninstalled? =

Yes. Uninstalling the plugin via the WordPress Plugins screen runs `uninstall.php` and removes its custom queue/log tables, options, transients, and scheduled cron hooks.

= Can I import custom post types? =

Yes. Enter the custom post type's REST base (for example, `portfolio`) under Filters, and optionally map it to a local post type under "Save on this site as".

== Screenshots ==

1. Import tab — Connect to any source WordPress site, choose full-site or slug-based imports, configure filters, and monitor live progress.
2. Authors tab — Scan imported posts, pages, and custom post types to match original authors to local WordPress users.
3. Settings tab — Configure batch size, REST page size, rate limiting, SSL verification, and the private/ACF/SEO meta allowlist.

== Changelog ==

= 1.0.1 =
* Added WordPress.org directory screenshots and updated Tested up to WordPress 7.2.

= 1.0.0 =
* Initial public WordPress.org release of RestPull – REST API Content Importer.
* Full-site and slug-based REST API imports for posts, pages, and custom post types.
* Background processing via WP-Cron / Action Scheduler, dry-run mode, and custom queue/log tables with CSV export.
* Gutenberg block remapping, media sideloading, internal link rewriting, Yoast/Rank Math SEO meta, and author reassignment.
