<?php
/**
 * Detail page: breadcrumb or back link.
 *
 * $jv['back'] has type (breadcrumb, link or none), url and label.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$jv_back = $jv['back'];

if ( 'none' === $jv_back['type'] ) {
	return;
}

if ( 'link' === $jv_back['type'] || '' === $jv['title'] ) : ?>
	<p class="jv-events__back"><a href="<?php echo esc_url( $jv_back['url'] ); ?>"><?php esc_html_e( '← Back to events', 'juntavio-events' ); ?></a></p>
<?php else : ?>
	<nav class="jv-events__breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'juntavio-events' ); ?>">
		<ol>
			<li><a href="<?php echo esc_url( $jv_back['url'] ); ?>"><?php echo esc_html( $jv_back['label'] ); ?></a></li>
			<li aria-current="page"><?php echo esc_html( $jv['title'] ); ?></li>
		</ol>
	</nav>
	<?php
endif;
