<?php
/**
 * Plugin Name:       Juntavio Events
 * Description:       Display events from the Juntavio city API as a block and shortcode, with cached API requests.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Fabian Kleine
 * Plugin URI:        https://github.com/Fabian-Kleine/juntavio-wordpress-plugin
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       juntavio-events
 * Domain Path:       /languages
 *
 * @package JuntavioEvents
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
require_once JV_EVENTS_DIR . 'includes/class-jv-events-templates.php';
require_once JV_EVENTS_DIR . 'includes/class-jv-events-map.php';
require_once JV_EVENTS_DIR . 'includes/class-jv-events-detail.php';

/**
 * Boots the plugin's admin-facing pieces.
 *
 * The API client and cache are stateless helpers used on demand by the block
 * and shortcode; only the settings screen needs to hook in on load.
 */
function juntavio_events_init() {
	JV_Events_Settings::instance()->register();
	JV_Events_Detail::register();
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
 * locale, excerpt, image and columns. For page builders it also takes
 * `variant` ("plain" drops the card boxes), `class` (extra wrapper classes)
 * `accent` (a hex colour for badges, chips and buttons) and `detailurl`
 * (open event details on another page, e.g. a teaser linking to /events/).
 * Detail page: `detailstyle` (page|card), `detailheading` (h1|h2),
 * `detailback` (breadcrumb|link|none), `detailsections` (comma-separated
 * list of description, facts, location, organizer, actions) and `listurl`
 * (target of the back link).
 *
 * @param array<string,mixed>|string $atts Shortcode attributes.
 * @return string
 */
function juntavio_events_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'          => 6,
			'categories'     => '',
			'date'           => '',
			'customdate'     => '',
			'free'           => 'false',
			'sort'           => 'date',
			'locale'         => '',
			'excerpt'        => 0,
			'image'          => 'true',
			'columns'        => 3,
			'detail'         => 'true',
			'filters'        => '',
			'variant'        => '',
			'class'          => '',
			'accent'         => '',
			'detailurl'      => '',
			'cache'          => 0,
			'listurl'        => '',
			'detailstyle'    => 'page',
			'detailheading'  => 'h2',
			'detailback'     => 'breadcrumb',
			'detailsections' => null,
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
		'limit'          => (int) $atts['limit'],
		'categories'     => $atts['categories'],
		'date'           => $atts['date'],
		'customDate'     => $atts['customdate'],
		'free'           => filter_var( $atts['free'], FILTER_VALIDATE_BOOLEAN ),
		'sort'           => $atts['sort'],
		'locale'         => $atts['locale'],
		'excerpt'        => (int) $atts['excerpt'],
		'show_image'     => filter_var( $atts['image'], FILTER_VALIDATE_BOOLEAN ),
		'columns'        => $columns,
		'enable_detail'  => filter_var( $atts['detail'], FILTER_VALIDATE_BOOLEAN ),
		'user_filters'   => $user_filters,
		'detail_url'     => esc_url_raw( (string) $atts['detailurl'] ),
		'cache_ttl'      => absint( $atts['cache'] ),
		'list_url'       => esc_url_raw( (string) $atts['listurl'] ),
		'detail_style'   => (string) $atts['detailstyle'],
		'detail_heading' => (string) $atts['detailheading'],
		'detail_back'    => (string) $atts['detailback'],
	);

	if ( null !== $atts['detailsections'] ) {
		$args['detail_sections'] = array_filter( array_map( 'trim', explode( ',', (string) $atts['detailsections'] ) ) );
	}

	$inner = JV_Events_Render::cards_html( $args );

	$classes = array( 'jv-events' );
	if ( 'plain' === $atts['variant'] ) {
		$classes[] = 'is-style-plain';
	}
	foreach ( preg_split( '/\s+/', (string) $atts['class'], -1, PREG_SPLIT_NO_EMPTY ) as $extra ) {
		$extra = sanitize_html_class( $extra );
		if ( '' !== $extra ) {
			$classes[] = $extra;
		}
	}

	$style  = '--jv-columns:' . $columns . ';';
	$accent = sanitize_hex_color( (string) $atts['accent'] );
	if ( $accent ) {
		$style .= '--jv-accent:' . $accent . ';';
	}

	return sprintf(
		'<div class="%1$s" style="%2$s">%3$s</div>',
		esc_attr( implode( ' ', $classes ) ),
		esc_attr( $style ),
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
			__( 'Add your API key under Settings → Juntavio Events.', 'juntavio-events' ),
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
 * Registers the Juntavio Events block from the build manifest.
 *
 * Uses the WP 6.8 metadata-collection API, which registers the block type and
 * its editor assets in one call.
 *
 * @see https://make.wordpress.org/core/2025/03/13/more-efficient-block-type-registration-in-6-8/
 *
 * @return void
 */
function juntavio_events_register_block() {
	wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );

	// Let the block editor UI use translations shipped in languages/ (JSON
	// files generated from the .po files). Translations installed in
	// wp-content/languages still take precedence.
	wp_set_script_translations( 'juntavio-events-editor-script', 'juntavio-events', JV_EVENTS_DIR . 'languages' );
}
add_action( 'init', 'juntavio_events_register_block' );

/**
 * Loads translations shipped in the plugin's languages/ folder.
 *
 * WordPress loads translations from wp-content/languages on its own; this adds
 * the bundled .mo files as a fallback for sites installing from GitHub.
 *
 * @return void
 */
function juntavio_events_load_textdomain() {
	load_plugin_textdomain( 'juntavio-events', false, dirname( plugin_basename( JV_EVENTS_FILE ) ) . '/languages' );
}
add_action( 'init', 'juntavio_events_load_textdomain', 0 );
