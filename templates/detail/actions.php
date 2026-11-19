<?php
/**
 * Detail page: event website, calendar file and share links.
 *
 * "Copy link" and the native "Share" button need assets/detail.js; the
 * native button stays hidden on devices without the Web Share API.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="jv-events__section jv-events__section--actions">
	<div class="jv-events__actions">
		<?php if ( '' !== $jv['external'] ) : ?>
			<a class="jv-events__button jv-events__external" href="<?php echo esc_url( $jv['external'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Visit event page', 'juntavio-events' ); ?></a>
		<?php endif; ?>
		<?php if ( '' !== $jv['ics_url'] ) : ?>
			<a class="jv-events__button jv-events__button--secondary" href="<?php echo esc_url( $jv['ics_url'] ); ?>" rel="nofollow" download><?php esc_html_e( 'Add to calendar', 'juntavio-events' ); ?></a>
		<?php endif; ?>
		<button type="button" class="jv-events__button jv-events__button--secondary" data-jv-share data-title="<?php echo esc_attr( $jv['title'] ); ?>" data-url="<?php echo esc_url( $jv['page_url'] ); ?>" hidden><?php esc_html_e( 'Share', 'juntavio-events' ); ?></button>
	</div>

	<?php if ( ! empty( $jv['share'] ) ) : ?>
		<p class="jv-events__share">
			<span class="jv-events__share-label"><?php esc_html_e( 'Share:', 'juntavio-events' ); ?></span>
			<?php foreach ( $jv['share'] as $jv_link ) : ?>
				<a class="jv-events__share-link jv-events__share-link--<?php echo esc_attr( sanitize_key( $jv_link['key'] ) ); ?>" href="<?php echo esc_url( $jv_link['url'], array( 'http', 'https', 'mailto' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $jv_link['label'] ); ?></a>
			<?php endforeach; ?>
			<button type="button" class="jv-events__share-link jv-events__copy" data-jv-copy="<?php echo esc_url( $jv['page_url'] ); ?>" data-done="<?php esc_attr_e( 'Link copied', 'juntavio-events' ); ?>" hidden><?php esc_html_e( 'Copy link', 'juntavio-events' ); ?></button>
		</p>
	<?php endif; ?>
</section>
