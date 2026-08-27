<?php
/**
 * Plugin Name:       Juntavio Events
 * Description:       Display events from the Juntavio city API as a block and shortcode, with cached API requests.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            The WordPress Contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       my-plugin
 *
 * @package CreateBlock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'JV_EVENTS_VERSION', '0.1.0' );
define( 'JV_EVENTS_FILE', __FILE__ );
define( 'JV_EVENTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'JV_EVENTS_URL', plugin_dir_url( __FILE__ ) );

require_once JV_EVENTS_DIR . 'includes/class-jv-events-settings.php';
require_once JV_EVENTS_DIR . 'includes/class-jv-events-client.php';
require_once JV_EVENTS_DIR . 'includes/class-jv-events-cache.php';

/**
 * Boots the plugin's admin-facing pieces.
 *
 * The API client and cache are stateless helpers used on demand by the block
 * and shortcode (Phase 2); only the settings screen needs to hook in on load.
 */
function juntavio_events_init() {
	JV_Events_Settings::instance()->register();
}
add_action( 'plugins_loaded', 'juntavio_events_init' );

/**
 * Registers the block(s) metadata from the `blocks-manifest.php` and registers the block type(s)
 * based on the registered block metadata. Behind the scenes, it registers also all assets so they can be enqueued
 * through the block editor in the corresponding context.
 *
 * @see https://make.wordpress.org/core/2025/03/13/more-efficient-block-type-registration-in-6-8/
 * @see https://make.wordpress.org/core/2024/10/17/new-block-type-registration-apis-to-improve-performance-in-wordpress-6-7/
 */
function create_block_my_plugin_block_init() {
	wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
}
add_action( 'init', 'create_block_my_plugin_block_init' );
