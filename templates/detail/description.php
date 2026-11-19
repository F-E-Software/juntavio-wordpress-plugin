<?php
/**
 * Detail page: lead paragraph, image and description.
 *
 * The lead_html and body_html values are already filtered with wp_kses().
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( '' === $jv['lead_html'] && '' === $jv['body_html'] && '' === $jv['image'] ) {
	return;
}
?>
<section class="jv-events__section jv-events__section--description">
	<?php if ( '' !== $jv['lead_html'] ) : ?>
		<p class="jv-events__lead"><?php echo $jv['lead_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered in JV_Events_Detail. ?></p>
	<?php endif; ?>

	<?php if ( '' !== $jv['image'] || '' !== $jv['body_html'] ) : ?>
		<div class="jv-events__content<?php echo '' !== $jv['image'] ? ' has-media' : ''; ?>">
			<?php if ( '' !== $jv['image'] ) : ?>
				<figure class="jv-events__detail-media">
					<img src="<?php echo esc_url( $jv['image'] ); ?>" alt="<?php echo esc_attr( $jv['title'] ); ?>" />
				</figure>
			<?php endif; ?>
			<?php if ( '' !== $jv['body_html'] ) : ?>
				<div class="jv-events__description">
					<?php echo $jv['body_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered in JV_Events_Detail. ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
