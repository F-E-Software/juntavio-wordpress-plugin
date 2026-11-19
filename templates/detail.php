<?php
/**
 * Event detail page.
 *
 * Override by copying to yourtheme/juntavio-events/detail.php. To change one
 * part only, override a section template in detail/ instead.
 *
 * Available: $jv (view model, see JV_Events_Detail::view()), $jv_args
 * (display arguments of the block or shortcode).
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<article class="jv-events__detail jv-events__detail--<?php echo esc_attr( $jv['style'] ); ?>">
	<?php
	// Each part is rendered by its own (overridable) template.
	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escape their own output.
	echo JV_Events_Templates::render( 'detail/back', $jv, $jv_args );
	echo JV_Events_Templates::render( 'detail/header', $jv, $jv_args );

	foreach ( JV_Events_Detail::sections( $jv, $jv_args ) as $jv_section ) {
		/**
		 * Fires before a detail section.
		 *
		 * @param string              $jv_section Section name.
		 * @param array<string,mixed> $jv         View model.
		 */
		do_action( 'juntavio_events_before_detail_section', $jv_section, $jv );

		echo JV_Events_Templates::render( 'detail/' . $jv_section, $jv, $jv_args );

		/**
		 * Fires after a detail section.
		 *
		 * @param string              $jv_section Section name.
		 * @param array<string,mixed> $jv         View model.
		 */
		do_action( 'juntavio_events_after_detail_section', $jv_section, $jv );
	}
	// phpcs:enable
	?>
</article>
