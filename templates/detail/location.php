<?php
/**
 * Detail page: location with optional map.
 *
 * $jv['location'] has name, address, line, lat, lng, map_url (the
 * "Open in maps" link) and map_html (embed, already safe; empty in
 * "Links only" mode). Map behaviour is set under Settings > Juntavio Events.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$jv_location = $jv['location'];

if ( '' === $jv_location['line'] && '' === $jv_location['map_html'] ) {
	return;
}
?>
<section class="jv-events__section jv-events__section--location">
	<<?php echo esc_html( $jv['section_tag'] ); ?> class="jv-events__section-title"><?php esc_html_e( 'Location', 'juntavio-events' ); ?></<?php echo esc_html( $jv['section_tag'] ); ?>>

	<?php
	echo $jv_location['map_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by JV_Events_Map.
	?>

	<dl class="jv-events__facts">
		<?php if ( '' !== $jv_location['line'] ) : ?>
			<div class="jv-events__fact jv-events__fact--venue">
				<dt><?php esc_html_e( 'Venue', 'juntavio-events' ); ?></dt>
				<dd>
					<?php if ( '' !== $jv_location['name'] ) : ?>
						<strong><?php echo esc_html( $jv_location['name'] ); ?></strong><br />
					<?php endif; ?>
					<?php echo esc_html( $jv_location['address'] ); ?>
				</dd>
			</div>
		<?php endif; ?>
		<?php if ( '' !== $jv_location['map_url'] ) : ?>
			<div class="jv-events__fact jv-events__fact--directions">
				<dt><?php esc_html_e( 'Directions', 'juntavio-events' ); ?></dt>
				<dd><a class="jv-events__map-link" href="<?php echo esc_url( $jv_location['map_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open in maps', 'juntavio-events' ); ?></a></dd>
			</div>
		<?php endif; ?>
	</dl>
</section>
