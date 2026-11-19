<?php
/**
 * Sets up the docs demo site (http://localhost:8890, `.wp-env.docs-demo.json`)
 * for the Juntavio documentation's "adapted look" and map screenshots.
 *
 * Dev only: not part of the plugin zip. Run it with `npm run docs:demo:setup`
 * after `npm run docs:demo:start`. It builds the Elementor city template
 * (`demo/city-template.php`) in English and German against the docs city
 * "Anytown", with the plugin's OpenStreetMap embed on the detail pages.
 * Idempotent: a second run resets the site.
 *
 * The API key is the fixed demo key of Anytown, created by
 * `pnpm db:demo-data:docs` in the monorepo. A local demo credential, not a
 * secret.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const JV_DOCS_DEMO_API_KEY = 'jvk_docsAnytown1_localDemoKeyForTheDocsScreenshots-notSecret';

WP_CLI::runcommand( 'theme install hello-biz --activate', array( 'exit_error' => false ) );
WP_CLI::runcommand( 'plugin activate elementor', array( 'exit_error' => false ) );
WP_CLI::runcommand( 'language core install de_DE', array( 'exit_error' => false ) );

update_option( 'WPLANG', '' );
update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'F j, Y' );
update_option( 'time_format', 'g:i a' );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();

foreach ( array( 'sample-page', 'hello-world' ) as $jv_slug ) {
	$jv_post = get_page_by_path( $jv_slug, OBJECT, array( 'page', 'post' ) );
	if ( $jv_post ) {
		wp_delete_post( $jv_post->ID, true );
	}
}

// The OpenStreetMap embed, with click-to-load consent.
update_option(
	JV_Events_Settings::OPTION,
	array_merge(
		JV_Events_Settings::defaults(),
		array(
			'api_key'     => JV_DOCS_DEMO_API_KEY,
			'locale'      => 'en',
			'map_mode'    => 'osm',
			'map_consent' => true,
		)
	)
);
JV_Events_Settings::bump_cache_version();

$jv_admin = get_user_by( 'login', 'admin' );
if ( $jv_admin ) {
	update_user_meta( $jv_admin->ID, 'locale', '' );
}

// The city template, once per language (English sets the front page).
$jv_template = __DIR__ . '/city-template.php';
foreach ( array( 'en', 'de' ) as $jv_lang ) {
	WP_CLI::runcommand( 'eval-file ' . escapeshellarg( $jv_template ) . ' ' . $jv_lang );
}

WP_CLI::success( 'Docs demo site ready at ' . home_url( '/' ) . ' and ' . home_url( '/startseite/' ) . ' (admin / password).' );
