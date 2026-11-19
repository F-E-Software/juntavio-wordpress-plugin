<?php
/**
 * Server-side render for the Juntavio Events block.
 *
 * @package JuntavioEvents
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner block content (unused).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$jv_columns = isset( $attributes['columns'] ) ? max( 1, (int) $attributes['columns'] ) : 3;

$jv_filter_categories = ! empty( $attributes['filterByCategory'] );

$jv_args = array(
	'limit'          => isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0,
	'categories'     => ( $jv_filter_categories && isset( $attributes['categories'] ) ) ? $attributes['categories'] : '',
	'date'           => isset( $attributes['dateFilter'] ) ? $attributes['dateFilter'] : '',
	'customDate'     => isset( $attributes['customDate'] ) ? (string) $attributes['customDate'] : '',
	'free'           => ! empty( $attributes['isFree'] ),
	'sort'           => isset( $attributes['sort'] ) ? $attributes['sort'] : 'date',
	'locale'         => isset( $attributes['locale'] ) ? $attributes['locale'] : '',
	'excerpt'        => isset( $attributes['excerptLength'] ) ? (int) $attributes['excerptLength'] : 0,
	'show_image'     => ! isset( $attributes['showImage'] ) || ! empty( $attributes['showImage'] ),
	'columns'        => $jv_columns,
	'enable_detail'  => ! isset( $attributes['enableDetail'] ) || ! empty( $attributes['enableDetail'] ),
	'user_filters'   => isset( $attributes['userFilters'] ) && is_array( $attributes['userFilters'] ) ? $attributes['userFilters'] : array(),
	'cache_ttl'      => isset( $attributes['cacheTtl'] ) ? (int) $attributes['cacheTtl'] : 0,
	'detail_url'     => isset( $attributes['detailUrl'] ) ? esc_url_raw( (string) $attributes['detailUrl'] ) : '',
	'list_url'       => isset( $attributes['listUrl'] ) ? esc_url_raw( (string) $attributes['listUrl'] ) : '',
	'detail_style'   => isset( $attributes['detailStyle'] ) ? (string) $attributes['detailStyle'] : 'page',
	'detail_heading' => isset( $attributes['detailHeading'] ) ? (string) $attributes['detailHeading'] : 'h2',
	'detail_back'    => isset( $attributes['detailBack'] ) ? (string) $attributes['detailBack'] : 'breadcrumb',
);

// Unset means "all sections"; an explicit list (even empty) is respected.
if ( isset( $attributes['detailSections'] ) && is_array( $attributes['detailSections'] ) ) {
	$jv_args['detail_sections'] = $attributes['detailSections'];
}

$jv_style  = '--jv-columns:' . $jv_columns . ';';
$jv_accent = isset( $attributes['accentColor'] ) ? sanitize_hex_color( (string) $attributes['accentColor'] ) : '';
if ( $jv_accent ) {
	$jv_style .= '--jv-accent:' . $jv_accent . ';';
}

$jv_inner   = JV_Events_Render::cards_html( $jv_args );
$jv_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'jv-events',
		'style' => $jv_style,
	)
);
?>
<div <?php echo wp_kses_data( $jv_wrapper ); ?>>
	<?php
	// $jv_inner is built by JV_Events_Render, which escapes every dynamic value
	// (esc_html/esc_url/esc_attr) and wp_kses()es any API HTML itself. It also
	// emits form controls (select/option/input) that wp_kses_post would strip.
	echo $jv_inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-escaped by JV_Events_Render.
	?>
</div>
