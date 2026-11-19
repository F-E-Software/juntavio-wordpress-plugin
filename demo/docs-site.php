<?php
/**
 * Sets up the wp-env tests site (http://localhost:8889) for the Juntavio
 * documentation screenshots.
 *
 * Dev only: not part of the plugin zip. Run it with `npm run docs:setup`.
 * The screenshots themselves are taken from the Juntavio monorepo
 * (`pnpm docs:screenshots wordpress/...`), which signs in here and
 * photographs the settings screen, the block editor and the front end.
 *
 * The tests site is used so the development site (port 8888, with the
 * Elementor demo) stays as it is. Idempotent: a second run resets the site to
 * the same state.
 *
 * The API key is the fixed demo key of the docs city "Anytown", created by
 * `pnpm db:demo-data:docs` in the monorepo. A local demo credential, not a
 * secret.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const JV_DOCS_API_KEY = 'jvk_docsAnytown1_localDemoKeyForTheDocsScreenshots-notSecret';

/*
 * A plain block theme and no page builder, so the shots show the plugin's own
 * look and no third-party admin notices. German is installed for the German
 * shots; the screenshot run switches the site and user language itself.
 */
WP_CLI::runcommand( 'theme activate twentytwentyfive', array( 'exit_error' => false ) );
WP_CLI::runcommand( 'plugin deactivate elementor', array( 'exit_error' => false ) );
WP_CLI::runcommand( 'language core install de_DE', array( 'exit_error' => false ) );
WP_CLI::runcommand( 'language theme install twentytwentyfive de_DE', array( 'exit_error' => false ) );

update_option( 'blogname', 'Anytown' );
update_option( 'blogdescription', '' );
update_option( 'WPLANG', '' );
update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'F j, Y' );
update_option( 'time_format', 'g:i a' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();

// Only the docs pages in the navigation.
foreach ( array( 'sample-page', 'hello-world' ) as $jv_slug ) {
	$jv_post = get_page_by_path( $jv_slug, OBJECT, array( 'page', 'post' ) );
	if ( $jv_post ) {
		wp_delete_post( $jv_post->ID, true );
	}
}

update_option(
	JV_Events_Settings::OPTION,
	array_merge(
		JV_Events_Settings::defaults(),
		array(
			'api_key' => JV_DOCS_API_KEY,
			'locale'  => 'en',
		)
	)
);
JV_Events_Settings::bump_cache_version();

// The admin of wp-env, without the block editor's welcome guide.
$jv_admin = get_user_by( 'login', 'admin' );
if ( $jv_admin ) {
	update_user_meta( $jv_admin->ID, 'locale', '' );
	update_user_meta(
		$jv_admin->ID,
		$GLOBALS['wpdb']->get_blog_prefix() . 'persisted_preferences',
		array(
			'core/edit-post' => array(
				'welcomeGuide'         => false,
				'welcomeGuideTemplate' => false,
			),
			'core'           => array(
				'enableChoosePatternModal' => false,
			),
			'_modified'      => gmdate( 'c' ),
		)
	);
}

/**
 * Creates or updates a published page, matched by its slug.
 *
 * @param string $slug    Page slug.
 * @param string $title   Page title.
 * @param string $content Block markup.
 * @return int Page id.
 */
function jv_docs_page( $slug, $title, $content ) {
	$existing = get_page_by_path( $slug );
	$page     = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => $content,
	);
	if ( $existing ) {
		$page['ID'] = $existing->ID;
		return wp_update_post( $page );
	}
	return wp_insert_post( $page );
}

$jv_events_page = jv_docs_page(
	'events',
	'Events',
	'<!-- wp:juntavio/events {"limit":6,"align":"wide","userFilters":["categories","date","free"]} /-->'
);

WP_CLI::success( 'Docs site ready at ' . get_permalink( $jv_events_page ) . ' (admin / password).' );
