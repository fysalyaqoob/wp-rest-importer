<?php
/**
 * Plugin Name: RestPull – REST API Content Importer
 * Plugin URI:  https://github.com/fysalyaqoob/wp-rest-importer
 * Description: Import posts, pages, media, categories, tags and authors from any public WordPress site via REST API.
 * Version:     1.0.0
 * Author:      Faisal Yaqoob
 * Author URI:  https://www.fysalyaqoob.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: restpull-rest-api-content-importer
 * Requires at least: 5.8
 * Tested up to: 6.7
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPRESTI_VERSION', '1.0.0' );
define( 'WPRESTI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPRESTI_URL', plugin_dir_url( __FILE__ ) );

require_once WPRESTI_DIR . 'includes/class-settings.php';
require_once WPRESTI_DIR . 'includes/class-api-client.php';
require_once WPRESTI_DIR . 'includes/class-queue-store.php';
require_once WPRESTI_DIR . 'includes/class-importer-links.php';
require_once WPRESTI_DIR . 'includes/class-importer-media.php';
require_once WPRESTI_DIR . 'includes/class-importer-meta.php';
require_once WPRESTI_DIR . 'includes/class-importer-terms.php';
require_once WPRESTI_DIR . 'includes/class-importer-gutenberg.php';
require_once WPRESTI_DIR . 'includes/class-importer.php';
require_once WPRESTI_DIR . 'includes/class-import-runner.php';
require_once WPRESTI_DIR . 'includes/class-background.php';
require_once WPRESTI_DIR . 'includes/class-ajax-handler.php';
require_once WPRESTI_DIR . 'includes/class-admin-page.php';

register_activation_hook( __FILE__, function () {
	WPRestI_Queue_Store::install_tables();
} );

add_action( 'plugins_loaded', function () {
	WPRestI_Queue_Store::ensure_tables();
	WPRestI_Background::init();
	new WPRestI_Admin_Page();
	new WPRestI_Ajax_Handler();
} );
