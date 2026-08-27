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
require_once JV_EVENTS_DIR . 'includes/class-jv-events-render.php';

/**
 * Boots the plugin's admin-facing pieces.
 *
 * The API client and cache are stateless helpers used on demand by the block
 * and shortcode; only the settings screen needs to hook in on load.
 */
function juntavio_events_init() {
	JV_Events_Settings::instance()->register();
}
add_action( 'plugins_loaded', 'juntavio_events_init' );

/**
 * Registers the shared front-end stylesheet and the shortcode.
 *
 * The style is registered (not enqueued) here; the renderer enqueues it only
 * when a block or shortcode is actually present on the page.
 *
 * @return void
 */
function juntavio_events_register_assets() {
	wp_register_style(
		JV_Events_Render::STYLE_HANDLE,
		JV_EVENTS_URL . 'assets/events.css',
		array(),
		JV_EVENTS_VERSION
	);

	add_shortcode( 'juntavio_events', 'juntavio_events_shortcode' );
}
add_action( 'init', 'juntavio_events_register_assets' );

/**
 * Renders the `[juntavio_events]` shortcode.
 *
 * Accepts the same options as the block: limit, categories, date, free, sort,
 * locale, excerpt, image and columns.
 *
 * @param array<string,mixed>|string $atts Shortcode attributes.
 * @return string
 */
function juntavio_events_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'      => 6,
			'categories' => '',
			'date'       => '',
			'customdate' => '',
			'free'       => 'false',
			'sort'       => 'date',
			'locale'     => '',
			'excerpt'    => 0,
			'image'      => 'true',
			'columns'    => 3,
			'detail'     => 'true',
			'filters'    => '',
		),
		$atts,
		'juntavio_events'
	);

	$user_filters = array_values(
		array_filter(
			array_map( 'trim', explode( ',', (string) $atts['filters'] ) ),
			static function ( $value ) {
				return in_array( $value, array( 'categories', 'date', 'free' ), true );
			}
		)
	);

	$columns = max( 1, (int) $atts['columns'] );

	$args = array(
		'limit'         => (int) $atts['limit'],
		'categories'    => $atts['categories'],
		'date'          => $atts['date'],
		'customDate'    => $atts['customdate'],
		'free'          => filter_var( $atts['free'], FILTER_VALIDATE_BOOLEAN ),
		'sort'          => $atts['sort'],
		'locale'        => $atts['locale'],
		'excerpt'       => (int) $atts['excerpt'],
		'show_image'    => filter_var( $atts['image'], FILTER_VALIDATE_BOOLEAN ),
		'columns'       => $columns,
		'enable_detail' => filter_var( $atts['detail'], FILTER_VALIDATE_BOOLEAN ),
		'user_filters'  => $user_filters,
	);

	$inner = JV_Events_Render::cards_html( $args );

	return sprintf(
		'<div class="jv-events" style="--jv-columns:%1$d;">%2$s</div>',
		$columns,
		$inner
	);
}

/**
 * Registers the editor-only REST proxy for the category picker.
 *
 * The browser must never see the API key, so the block editor asks WordPress
 * for categories and WordPress makes the authenticated (and cached) call.
 *
 * @return void
 */
function juntavio_events_register_rest() {
	register_rest_route(
		'juntavio-events/v1',
		'/categories',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'args'                => array(
				'locale' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
			'callback'            => 'juntavio_events_rest_categories',
		)
	);
}
add_action( 'rest_api_init', 'juntavio_events_register_rest' );

/**
 * Returns the category reference list as `[{ id, title }]` for the editor.
 *
 * @param WP_REST_Request $request REST request.
 * @return WP_REST_Response|WP_Error
 */
function juntavio_events_rest_categories( WP_REST_Request $request ) {
	if ( ! JV_Events_Settings::is_configured() ) {
		return new WP_Error(
			'jv_not_configured',
			__( 'Add your API key under Settings → Juntavio Events.', 'my-plugin' ),
			array( 'status' => 400 )
		);
	}

	$locale = $request->get_param( 'locale' );
	$locale = $locale ? $locale : (string) JV_Events_Settings::get( 'locale' );

	$data = JV_Events_Cache::get_categories( $locale );
	if ( is_wp_error( $data ) ) {
		return new WP_Error( 'jv_categories_failed', $data->get_error_message(), array( 'status' => 502 ) );
	}

	$list = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
	$out  = array();
	foreach ( $list as $category ) {
		if ( isset( $category['id'] ) ) {
			$out[] = array(
				'id'    => (int) $category['id'],
				'title' => isset( $category['title'] ) ? (string) $category['title'] : '#' . (int) $category['id'],
			);
		}
	}

	return rest_ensure_response( $out );
}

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
