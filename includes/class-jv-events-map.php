<?php
/**
 * Provider-neutral map links and embeds for the detail page.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the "Open in maps" link and the optional map embed.
 *
 * The plugin does not pick a map provider. Sites choose:
 *
 * - Links only (default): no embed, nothing is loaded from a third party.
 * - OpenStreetMap: OSM's own embed page in an iframe.
 * - Custom: an HTML template with placeholders (own tile server, Leaflet,
 *   Google Maps with the site's key, …), or the
 *   `juntavio_events_map_html` filter for full control.
 *
 * Embeds are click-to-load by default: a placeholder explains that data is
 * sent to the provider and the map only loads after the visitor agrees.
 */
class JV_Events_Map {

	/**
	 * Link templates per provider. Placeholders: {lat}, {lng}, {query}.
	 */
	const LINKS = array(
		'osm'    => 'https://www.openstreetmap.org/?mlat={lat}&mlon={lng}#map=17/{lat}/{lng}',
		'google' => 'https://www.google.com/maps/search/?api=1&query={lat},{lng}',
		'apple'  => 'https://maps.apple.com/?ll={lat},{lng}&q={query}',
	);

	/**
	 * The same providers when an event has an address but no coordinates.
	 */
	const SEARCH_LINKS = array(
		'osm'    => 'https://www.openstreetmap.org/search?query={query}',
		'google' => 'https://www.google.com/maps/search/?api=1&query={query}',
		'apple'  => 'https://maps.apple.com/?q={query}',
	);

	/**
	 * Map modes offered in the settings, as value => label.
	 *
	 * @return array<string,string>
	 */
	public static function modes() {
		return array(
			'links'  => __( 'Links only (no embedded map)', 'juntavio-events' ),
			'osm'    => __( 'OpenStreetMap embed', 'juntavio-events' ),
			'custom' => __( 'Custom embed (HTML template)', 'juntavio-events' ),
		);
	}

	/**
	 * Link providers offered in the settings, as value => label.
	 *
	 * @return array<string,string>
	 */
	public static function link_providers() {
		return array(
			'osm'    => 'OpenStreetMap',
			'google' => 'Google Maps',
			'apple'  => 'Apple Maps',
			'custom' => __( 'Custom URL', 'juntavio-events' ),
		);
	}

	/**
	 * The "Open in maps" URL for a location.
	 *
	 * @param array<string,mixed> $location Location from JV_Events_Detail.
	 * @return string
	 */
	public static function link_url( array $location ) {
		$provider = (string) JV_Events_Settings::get( 'map_link' );
		$has_geo  = null !== $location['lat'] && null !== $location['lng'];
		$query    = '' !== $location['line'] ? $location['line'] : '';

		if ( 'custom' === $provider ) {
			$template = (string) JV_Events_Settings::get( 'map_link_custom' );
		} elseif ( $has_geo ) {
			$template = isset( self::LINKS[ $provider ] ) ? self::LINKS[ $provider ] : self::LINKS['osm'];
		} elseif ( '' !== $query ) {
			$template = isset( self::SEARCH_LINKS[ $provider ] ) ? self::SEARCH_LINKS[ $provider ] : self::SEARCH_LINKS['osm'];
		} else {
			return '';
		}

		$url = self::fill( $template, $location, 'url' );

		/**
		 * Filters the "Open in maps" link on the detail page.
		 *
		 * @param string              $url      Link URL ('' hides the link).
		 * @param array<string,mixed> $location Location data (name, address, line, lat, lng).
		 */
		return (string) apply_filters( 'juntavio_events_map_link', esc_url_raw( $url ), $location );
	}

	/**
	 * The map embed, wrapped in a click-to-load placeholder when enabled.
	 *
	 * @param array<string,mixed> $location Location from JV_Events_Detail.
	 * @return string Safe HTML, or ''.
	 */
	public static function embed_html( array $location ) {
		$mode    = (string) JV_Events_Settings::get( 'map_mode' );
		$has_geo = null !== $location['lat'] && null !== $location['lng'];
		$embed   = '';

		if ( 'osm' === $mode && $has_geo ) {
			$embed    = self::osm_iframe( $location );
			$provider = 'OpenStreetMap';
		} elseif ( 'custom' === $mode ) {
			$template = (string) JV_Events_Settings::get( 'map_embed_custom' );
			$embed    = ( '' !== trim( $template ) && ( $has_geo || false === strpos( $template, '{lat}' ) ) ) ? self::fill( $template, $location, 'html' ) : '';
			$provider = (string) JV_Events_Settings::get( 'map_provider_name' );
		}

		/**
		 * Filters the map embed markup (before the click-to-load wrapper).
		 *
		 * Return any HTML, for example a Leaflet map with the city's own tiles
		 * or a Google Maps embed with the site's key. Return '' for no map.
		 *
		 * @param string              $embed    Embed HTML.
		 * @param array<string,mixed> $location Location data (name, address, line, lat, lng).
		 * @param string              $mode     Map mode setting: links, osm or custom.
		 */
		$embed = (string) apply_filters( 'juntavio_events_map_html', $embed, $location, $mode );
		if ( '' === trim( $embed ) ) {
			return '';
		}

		if ( ! JV_Events_Settings::get( 'map_consent' ) ) {
			return '<div class="jv-events__map">' . $embed . '</div>';
		}

		$provider = isset( $provider ) && '' !== trim( $provider ) ? $provider : __( 'the map provider', 'juntavio-events' );

		return '<div class="jv-events__map" data-jv-map>'
			. '<template>' . $embed . '</template>'
			. '<div class="jv-events__map-consent">'
			. '<p>' . esc_html(
				sprintf(
					/* translators: %s: map provider name, e.g. OpenStreetMap. */
					__( 'The map is loaded from %s. This sends your IP address to the provider.', 'juntavio-events' ),
					$provider
				)
			) . '</p>'
			. '<button type="button" class="jv-events__button jv-events__button--secondary" data-jv-map-load>'
			. esc_html__( 'Show map', 'juntavio-events' ) . '</button>'
			. '</div></div>';
	}

	/**
	 * OpenStreetMap's embeddable map page around the event's coordinates.
	 *
	 * @param array<string,mixed> $location Location.
	 * @return string
	 */
	private static function osm_iframe( array $location ) {
		$lat = (float) $location['lat'];
		$lng = (float) $location['lng'];
		$src = add_query_arg(
			array(
				'bbox'   => implode( ',', array( $lng - 0.006, $lat - 0.003, $lng + 0.006, $lat + 0.003 ) ),
				'layer'  => 'mapnik',
				'marker' => $lat . ',' . $lng,
			),
			'https://www.openstreetmap.org/export/embed.html'
		);

		return sprintf(
			'<iframe class="jv-events__map-frame" src="%1$s" title="%2$s" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>',
			esc_url( $src ),
			esc_attr(
				sprintf(
					/* translators: %s: venue or address. */
					__( 'Map: %s', 'juntavio-events' ),
					'' !== $location['line'] ? $location['line'] : 'OpenStreetMap'
				)
			)
		);
	}

	/**
	 * Replaces placeholders in a link or embed template.
	 *
	 * Placeholders: {lat}, {lng}, {name}, {address}, {query} (venue and
	 * address). In URLs every value is URL-encoded; in HTML {name},
	 * {address} and {query} are HTML-escaped and {query_url} is URL-encoded.
	 *
	 * @param string              $template Template.
	 * @param array<string,mixed> $location Location.
	 * @param string              $context  'url' or 'html'.
	 * @return string
	 */
	private static function fill( $template, array $location, $context ) {
		$lat   = null === $location['lat'] ? '' : (string) (float) $location['lat'];
		$lng   = null === $location['lng'] ? '' : (string) (float) $location['lng'];
		$query = $location['line'];

		if ( 'url' === $context ) {
			$values = array(
				'{lat}'       => $lat,
				'{lng}'       => $lng,
				'{name}'      => rawurlencode( $location['name'] ),
				'{address}'   => rawurlencode( $location['address'] ),
				'{query}'     => rawurlencode( $query ),
				'{query_url}' => rawurlencode( $query ),
			);
		} else {
			$values = array(
				'{lat}'       => esc_attr( $lat ),
				'{lng}'       => esc_attr( $lng ),
				'{name}'      => esc_attr( $location['name'] ),
				'{address}'   => esc_attr( $location['address'] ),
				'{query}'     => esc_attr( $query ),
				'{query_url}' => rawurlencode( $query ),
			);
		}

		return strtr( $template, $values );
	}
}
