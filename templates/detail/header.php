<?php
/**
 * Detail page: title, with an optional accent mark.
 *
 * The mark is hidden unless a site sets --jv-detail-mark: block. Style it with
 * --jv-detail-mark-* tokens and give it a shape (e.g. a wave) with
 * --jv-detail-mark-mask (a CSS mask image).
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$jv_tag = 'h1' === $jv['heading_tag'] ? 'h1' : 'h2';
?>
<header class="jv-events__header">
	<<?php echo esc_html( $jv_tag ); ?> class="jv-events__title"><?php echo esc_html( $jv['title'] ); ?></<?php echo esc_html( $jv_tag ); ?>>
	<span class="jv-events__mark" aria-hidden="true"></span>
</header>
