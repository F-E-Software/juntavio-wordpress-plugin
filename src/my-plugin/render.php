<?php
/**
 * Server-side render for the Juntavio Events block.
 *
 * @package CreateBlock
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
	'limit'         => isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0,
	'categories'    => ( $jv_filter_categories && isset( $attributes['categories'] ) ) ? $attributes['categories'] : '',
	'date'          => isset( $attributes['dateFilter'] ) ? $attributes['dateFilter'] : '',
	'free'          => ! empty( $attributes['isFree'] ),
	'sort'          => isset( $attributes['sort'] ) ? $attributes['sort'] : 'date',
	'locale'        => isset( $attributes['locale'] ) ? $attributes['locale'] : '',
	'excerpt'       => isset( $attributes['excerptLength'] ) ? (int) $attributes['excerptLength'] : 0,
	'show_image'    => ! isset( $attributes['showImage'] ) || ! empty( $attributes['showImage'] ),
	'columns'       => $jv_columns,
	'enable_detail' => ! isset( $attributes['enableDetail'] ) || ! empty( $attributes['enableDetail'] ),
);

$jv_inner   = JV_Events_Render::cards_html( $jv_args );
$jv_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'jv-events',
		'style' => '--jv-columns:' . $jv_columns . ';',
	)
);
?>
<div <?php echo wp_kses_data( $jv_wrapper ); ?>>
	<?php echo wp_kses_post( $jv_inner ); ?>
</div>
