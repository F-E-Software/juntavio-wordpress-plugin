<?php
/**
 * Detail page: organizer.
 *
 * $jv['organizer'] has name, image, website and socials (label + url).
 * The Juntavio API does not expose organizer phone, email or address.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$jv_org = $jv['organizer'];

if ( '' === $jv_org['name'] ) {
	return;
}
?>
<section class="jv-events__section jv-events__section--organizer">
	<<?php echo esc_html( $jv['section_tag'] ); ?> class="jv-events__section-title"><?php esc_html_e( 'Organizer', 'juntavio-events' ); ?></<?php echo esc_html( $jv['section_tag'] ); ?>>
	<dl class="jv-events__facts">
		<div class="jv-events__fact jv-events__fact--organizer">
			<dt><?php esc_html_e( 'Name', 'juntavio-events' ); ?></dt>
			<dd><strong><?php echo esc_html( $jv_org['name'] ); ?></strong></dd>
		</div>
		<?php if ( '' !== $jv_org['website'] ) : ?>
			<div class="jv-events__fact jv-events__fact--website">
				<dt><?php esc_html_e( 'Website', 'juntavio-events' ); ?></dt>
				<dd><a href="<?php echo esc_url( $jv_org['website'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $jv_org['website'] ) ) ); ?></a></dd>
			</div>
		<?php endif; ?>
		<?php if ( ! empty( $jv_org['socials'] ) ) : ?>
			<div class="jv-events__fact jv-events__fact--social">
				<dt><?php esc_html_e( 'Social media', 'juntavio-events' ); ?></dt>
				<dd>
					<?php
					$jv_links = array();
					foreach ( $jv_org['socials'] as $jv_social ) {
						$jv_links[] = '<a href="' . esc_url( $jv_social['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $jv_social['label'] ) . '</a>';
					}
					echo implode( ', ', $jv_links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each link escaped above.
					?>
				</dd>
			</div>
		<?php endif; ?>
	</dl>
</section>
