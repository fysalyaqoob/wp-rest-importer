# RestPull – REST API Content Importer
by Faisal Yaqoob — https://www.fysalyaqoob.com/

Import WordPress posts, pages, and custom post types from any public WordPress site using the WordPress REST API. Use it to migrate content between sites, sync staging to production, or copy a single page by slug, with Gutenberg blocks, media, SEO meta, and authors carried over.

## Features

- Full-site or slug-based import (multiple slugs supported)
- Import modes: overwrite, new only, update only
- Date range, category slug, and status filters
- Optional custom post type REST base
- Background import via WP-Cron (close the browser tab)
- Test connection before importing
- Cancel import / clear session
- Queue and log stored in custom DB tables (scalable for large sites)
- Pipelined fetch → import (configurable batch and page size)
- Load more + download log as CSV
- Gutenberg / classic detection with Application Password support
- Page hierarchy, sticky posts, formats, menu order
- Yoast / Rank Math SEO fields (title, description, OG)
- Author reassignment tool
- Plugin settings tab
- Developer hooks: `wpresti_skip_item`, `wpresti_before_import_item`, `wpresti_after_import_item`, `wpresti_item_data`, `wpresti_rest_query_args`

## Requirements

- WordPress 5.8+
- PHP 7.4+
- Source site REST API publicly reachable (Application Password recommended)

## Installation

1. Download the latest ZIP from the [Releases page](https://github.com/fysalyaqoob/wp-rest-importer/releases) or upload the plugin folder to `wp-content/plugins/`
2. Activate the plugin
3. Go to **Tools → RestPull Importer**

## Usage

1. Enter source URL → **Test Connection**
2. Choose import type, mode, filters, optional slug(s) or CPT base
3. Enable **Run in background** for large sites
4. **Start Import** — monitor progress or leave it to WP-Cron
5. **Download log CSV** when finished
6. **Reassign Authors** after creating matching local users

## Example output

Each imported item is written to the import log, which you can view in the admin and download as CSV. The columns are:

| Title | Type | Format | Status | Action | Time |
| :--- | :--- | :--- | :--- | :--- | :--- |
| About Us | page | gutenberg-raw | Created | Created | 14:02:11 |
| Pricing | page | classic | Updated | Updated | 14:02:13 |
| Hello World | post | gutenberg-reconstructed | Skipped (exists) | Skipped | 14:02:14 |

`Format` shows how the content was detected: `gutenberg-raw` (raw blocks, needs an Application Password on the source site), `gutenberg-reconstructed` (rebuilt from rendered HTML), or `classic`. Use **Dry run** to preview what would be created or updated without writing anything.

## Settings

**Settings** tab: batch size, REST page size, default import mode, SSL verify, rate limit, completion email.

## Uninstall

Removing the plugin deletes custom tables and options (`uninstall.php`).

## Support and contributing

- **Questions and bug reports:** [open an issue](https://github.com/fysalyaqoob/wp-rest-importer/issues). Include your WordPress and PHP versions and the log CSV if an import failed.
- **Contributing:** see [CONTRIBUTING.md](CONTRIBUTING.md). Pull requests are welcome; please run `php -l` on changed files first.
- **Custom WordPress development:** [fysalyaqoob.com](https://www.fysalyaqoob.com/)

## License

GPL-2.0-or-later — https://www.gnu.org/licenses/gpl-2.0.html
