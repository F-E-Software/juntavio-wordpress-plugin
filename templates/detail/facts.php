<?php
/**
 * Detail page: facts table (date, category, admission, …).
 *
 * Rows come from $jv['facts']; add your own with the
 * juntavio_events_detail_facts filter. value_html is already escaped.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( empty( $jv['facts'] ) ) {
	return;
}
?>
<section class="jv-events__section jv-events__section--facts">
	<dl class="jv-events__facts">
		<?php foreach ( $jv['facts'] as $jv_row ) : ?>
			<div class="jv-events__fact jv-events__fact--<?php echo esc_attr( sanitize_key( $jv_row['key'] ) ); ?>">
				<dt><?php echo esc_html( $jv_row['label'] ); ?></dt>
				<dd><?php echo wp_kses_post( $jv_row['value_html'] ); ?></dd>
			</div>
		<?php endforeach; ?>
	</dl>
</section>
