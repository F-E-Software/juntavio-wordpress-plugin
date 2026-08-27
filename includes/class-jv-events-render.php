<?php
/**
 * Shared HTML rendering for the Juntavio Events block and shortcode.
 *
 * @package CreateBlock
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns a set of display arguments into the events markup.
 *
 * Both the block's `render.php` and the `[juntavio_events]` shortcode funnel
 * through {@see cards_html()}, so the two surfaces stay pixel-identical and the
 * caching/error handling lives in exactly one place.
 */
class JV_Events_Render {

	/**
	 * Style handle registered in the bootstrap.
	 */
	const STYLE_HANDLE = 'juntavio-events';

	/**
	 * Renders the inner markup (cards, an empty state, or an admin-only notice).
	 *
	 * The caller supplies the wrapper element, so the block can attach
	 * `get_block_wrapper_attributes()` while the shortcode uses a plain div.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return string Escaped HTML.
	 */
	public static function cards_html( array $args ) {
		wp_enqueue_style( self::STYLE_HANDLE );

		if ( ! JV_Events_Settings::is_configured() ) {
			return self::admin_notice(
				__( 'Juntavio Events: add your API key under Settings → Juntavio Events.', 'my-plugin' )
			);
		}

		// When detail links are enabled and one was clicked, this same surface
		// renders the single event instead of the listing.
		$enable_detail = ! isset( $args['enable_detail'] ) || ! empty( $args['enable_detail'] );
		if ( $enable_detail ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display selector, no state change.
			$requested = isset( $_GET['jv_event'] ) ? sanitize_text_field( wp_unslash( $_GET['jv_event'] ) ) : '';
			if ( '' !== $requested ) {
				return self::detail_html( $requested, $args );
			}
		}

		$params = self::build_params( $args );
		$data   = JV_Events_Cache::get_events( $params );

		if ( is_wp_error( $data ) ) {
			return self::admin_notice(
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Juntavio Events could not load: %s', 'my-plugin' ),
					$data->get_error_message()
				)
			);
		}

		$events = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		if ( empty( $events ) ) {
			return '<p class="jv-events__empty">' . esc_html__( 'No upcoming events.', 'my-plugin' ) . '</p>';
		}

		$category_map = self::category_map( isset( $params['locale'] ) ? $params['locale'] : 'en' );

		$cards = '';
		foreach ( $events as $event ) {
			if ( is_array( $event ) ) {
				$cards .= self::card( $event, $args, $category_map, $enable_detail );
			}
		}

		return $cards;
	}

	/**
	 * Builds a category id => title lookup for the given locale.
	 *
	 * The event listing carries only `categoryId`, so the human name comes from
	 * the (separately cached) category reference. A failure here just means no
	 * pills, never a broken listing.
	 *
	 * @param string $locale Locale for the titles.
	 * @return array<int,string>
	 */
	private static function category_map( $locale ) {
		$data = JV_Events_Cache::get_categories( $locale );
		if ( is_wp_error( $data ) ) {
			return array();
		}

		$list = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		$map  = array();
		foreach ( $list as $category ) {
			if ( isset( $category['id'], $category['title'] ) ) {
				$map[ (int) $category['id'] ] = (string) $category['title'];
			}
		}
		return $map;
	}

	/**
	 * Maps display arguments to Juntavio API query parameters.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return array<string,mixed>
	 */
	private static function build_params( array $args ) {
		$params = array();

		$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 0;
		if ( $limit > 0 ) {
			$params['limit'] = min( 100, $limit );
		}

		if ( ! empty( $args['categories'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', (string) $args['categories'] ) ) );
			if ( ! empty( $ids ) ) {
				$params['categories'] = implode( ',', $ids );
			}
		}

		$presets = array(
			'today',
			'tomorrow',
			'this_week',
			'this_weekend',
			'next_week',
			'next_weekend',
			'this_month',
			'custom_date',
		);
		if ( ! empty( $args['date'] ) && in_array( $args['date'], $presets, true ) ) {
			$params['date'] = $args['date'];
			if ( 'custom_date' === $args['date'] && ! empty( $args['customDate'] ) ) {
				$params['customDate'] = preg_replace( '/[^0-9-]/', '', (string) $args['customDate'] );
			}
		}

		if ( ! empty( $args['free'] ) ) {
			$params['isFree'] = 'true';
		}

		$params['sort'] = ( isset( $args['sort'] ) && 'newest' === $args['sort'] ) ? 'newest' : 'date';

		$params['locale'] = self::resolve_locale( $args );

		$excerpt = isset( $args['excerpt'] ) ? (int) $args['excerpt'] : 0;
		if ( $excerpt > 0 ) {
			$params['excerpt'] = min( 500, $excerpt );
		}

		return $params;
	}

	/**
	 * Renders a single event card.
	 *
	 * @param array<string,mixed> $event         An event from the API.
	 * @param array<string,mixed> $args          Display arguments.
	 * @param array<int,string>   $category_map  Category id => title lookup.
	 * @param bool                $enable_detail Whether the card links to its detail view.
	 * @return string
	 */
	private static function card( array $event, array $args, array $category_map = array(), $enable_detail = false ) {
		$title       = isset( $event['title'] ) ? (string) $event['title'] : '';
		$location    = isset( $event['location'] ) ? (string) $event['location'] : '';
		$image       = isset( $event['image'] ) ? (string) $event['image'] : '';
		$is_free     = ! empty( $event['isFree'] );
		$excerpt     = isset( $event['descriptionText'] ) ? (string) $event['descriptionText'] : '';
		$show_image  = ! isset( $args['show_image'] ) || ! empty( $args['show_image'] );
		$when        = self::format_when( $event );
		$category_id = isset( $event['categoryId'] ) ? (int) $event['categoryId'] : 0;
		$category    = ( $category_id && isset( $category_map[ $category_id ] ) ) ? $category_map[ $category_id ] : '';
		$event_id    = isset( $event['id'] ) ? (string) $event['id'] : '';
		$linkable    = $enable_detail && '' !== $event_id;

		if ( $linkable ) {
			$href = add_query_arg( 'jv_event', $event_id );
			$html = '<a class="jv-events__card jv-events__card--link" href="' . esc_url( $href ) . '">';
		} else {
			$html = '<article class="jv-events__card">';
		}

		if ( $show_image && '' !== $image ) {
			$html .= sprintf(
				'<div class="jv-events__media"><img src="%1$s" alt="%2$s" loading="lazy" /></div>',
				esc_url( $image ),
				esc_attr( $title )
			);
		}

		$html .= '<div class="jv-events__body">';

		if ( '' !== $category ) {
			$html .= '<span class="jv-events__category">' . esc_html( $category ) . '</span>';
		}

		if ( '' !== $when ) {
			$html .= '<p class="jv-events__date">' . esc_html( $when ) . '</p>';
		}

		if ( '' !== $title ) {
			$html .= '<h3 class="jv-events__title">' . esc_html( $title ) . '</h3>';
		}

		$meta = array();
		if ( '' !== $location ) {
			$meta[] = '<span class="jv-events__location">' . esc_html( $location ) . '</span>';
		}
		if ( $is_free ) {
			$meta[] = '<span class="jv-events__badge">' . esc_html__( 'Free', 'my-plugin' ) . '</span>';
		}
		if ( ! empty( $meta ) ) {
			$html .= '<p class="jv-events__meta">' . implode( ' ', $meta ) . '</p>';
		}

		if ( '' !== $excerpt ) {
			$html .= '<p class="jv-events__excerpt">' . esc_html( $excerpt ) . '</p>';
		}

		$html .= '</div>' . ( $linkable ? '</a>' : '</article>' );

		return $html;
	}

	/**
	 * Formats an event's start (and optional end) for display in the site's zone.
	 *
	 * @param array<string,mixed> $event An event from the API.
	 * @return string
	 */
	private static function format_when( array $event ) {
		$start = isset( $event['startDateTime'] ) ? strtotime( (string) $event['startDateTime'] ) : false;
		if ( ! $start ) {
			return '';
		}

		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		return (string) wp_date( $format, $start );
	}

	/**
	 * Returns a notice for logged-in admins, and nothing for visitors.
	 *
	 * A misconfiguration or API outage should never surface an error to the
	 * public; it should just render nothing.
	 *
	 * @param string $message Message to show to admins.
	 * @return string
	 */
	private static function admin_notice( $message ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p class="jv-events__notice">' . esc_html( $message ) . '</p>';
		}
		return '';
	}

	/**
	 * Resolves the effective locale: the block/shortcode override, else the setting.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return string
	 */
	private static function resolve_locale( array $args ) {
		$locale = ! empty( $args['locale'] ) ? (string) $args['locale'] : (string) JV_Events_Settings::get( 'locale' );
		$locale = preg_replace( '/[^a-zA-Z_-]/', '', $locale );
		return '' !== $locale ? $locale : 'en';
	}

	/**
	 * Renders the single-event detail view for a requested id.
	 *
	 * @param string              $id   Event id from the `jv_event` query var.
	 * @param array<string,mixed> $args Display arguments.
	 * @return string
	 */
	private static function detail_html( $id, array $args ) {
		$locale = self::resolve_locale( $args );
		$data   = JV_Events_Cache::get_event( $id, $locale );
		$back   = self::back_link();

		if ( is_wp_error( $data ) ) {
			$error_data = $data->get_error_data();
			$status     = is_array( $error_data ) && isset( $error_data['status'] ) ? (int) $error_data['status'] : 0;
			if ( 404 === $status ) {
				return $back . '<p class="jv-events__empty">' . esc_html__( 'This event could not be found.', 'my-plugin' ) . '</p>';
			}
			return $back . self::admin_notice(
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Juntavio Events could not load this event: %s', 'my-plugin' ),
					$data->get_error_message()
				)
			);
		}

		$event = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		if ( empty( $event ) ) {
			return $back . '<p class="jv-events__empty">' . esc_html__( 'This event could not be found.', 'my-plugin' ) . '</p>';
		}

		$category_map = self::category_map( $locale );
		return $back . self::detail_card( $event, $args, $category_map );
	}

	/**
	 * Builds the "back to events" link (the current URL without `jv_event`).
	 *
	 * @return string
	 */
	private static function back_link() {
		return '<p class="jv-events__back"><a href="' . esc_url( remove_query_arg( 'jv_event' ) ) . '">'
			. esc_html__( '← Back to events', 'my-plugin' ) . '</a></p>';
	}

	/**
	 * Renders the full detail card for a single event.
	 *
	 * @param array<string,mixed> $event        The event from the detail endpoint.
	 * @param array<string,mixed> $args         Display arguments.
	 * @param array<int,string>   $category_map Category id => title lookup.
	 * @return string
	 */
	private static function detail_card( array $event, array $args, array $category_map = array() ) {
		$title       = isset( $event['title'] ) ? (string) $event['title'] : '';
		$image       = isset( $event['image'] ) ? (string) $event['image'] : '';
		$location    = isset( $event['location'] ) ? (string) $event['location'] : '';
		$address     = isset( $event['address'] ) ? (string) $event['address'] : '';
		$is_free     = ! empty( $event['isFree'] );
		$external    = isset( $event['externalLink'] ) ? (string) $event['externalLink'] : '';
		$lat         = isset( $event['lat'] ) ? $event['lat'] : null;
		$lng         = isset( $event['lng'] ) ? $event['lng'] : null;
		$desc_html   = isset( $event['descriptionHtml'] ) ? (string) $event['descriptionHtml'] : '';
		$show_image  = ! isset( $args['show_image'] ) || ! empty( $args['show_image'] );
		$when        = self::format_when( $event );
		$category_id = isset( $event['categoryId'] ) ? (int) $event['categoryId'] : 0;
		$category    = ( $category_id && isset( $category_map[ $category_id ] ) ) ? $category_map[ $category_id ] : '';

		$html = '<article class="jv-events__detail">';

		if ( $show_image && '' !== $image ) {
			$html .= sprintf(
				'<div class="jv-events__detail-media"><img src="%1$s" alt="%2$s" /></div>',
				esc_url( $image ),
				esc_attr( $title )
			);
		}

		$html .= '<div class="jv-events__detail-body">';

		$pills = array();
		if ( '' !== $category ) {
			$pills[] = '<span class="jv-events__category">' . esc_html( $category ) . '</span>';
		}
		if ( $is_free ) {
			$pills[] = '<span class="jv-events__badge">' . esc_html__( 'Free', 'my-plugin' ) . '</span>';
		}
		if ( ! empty( $pills ) ) {
			$html .= '<p class="jv-events__meta">' . implode( ' ', $pills ) . '</p>';
		}

		if ( '' !== $when ) {
			$html .= '<p class="jv-events__date">' . esc_html( $when ) . '</p>';
		}

		if ( '' !== $title ) {
			$html .= '<h2 class="jv-events__title">' . esc_html( $title ) . '</h2>';
		}

		$location_line = trim( $location . ( '' !== $location && '' !== $address ? ', ' : '' ) . $address );
		if ( '' !== $location_line ) {
			$html .= '<p class="jv-events__location">' . esc_html( $location_line );
			if ( is_numeric( $lat ) && is_numeric( $lng ) ) {
				$map_url = add_query_arg(
					array(
						'mlat' => $lat,
						'mlon' => $lng,
					),
					'https://www.openstreetmap.org/'
				);
				$html   .= ' <a class="jv-events__map" href="' . esc_url( $map_url ) . '" target="_blank" rel="noopener noreferrer">'
					. esc_html__( 'View map', 'my-plugin' ) . '</a>';
			}
			$html .= '</p>';
		}

		if ( '' !== $desc_html ) {
			$html .= '<div class="jv-events__description">'
				. wp_kses( $desc_html, self::allowed_description_html(), array( 'http', 'https', 'mailto', 'tel' ) )
				. '</div>';
		}

		if ( '' !== $external ) {
			$html .= '<p><a class="jv-events__external" href="' . esc_url( $external ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Visit event page', 'my-plugin' ) . '</a></p>';
		}

		$html .= '</div></article>';

		return $html;
	}

	/**
	 * The tag allowlist for a rendered event description.
	 *
	 * Mirrors the elements the API documents `descriptionHtml` can contain. The
	 * API already sanitizes; this is defense in depth for embedded third-party
	 * HTML, as the docs recommend.
	 *
	 * @return array<string,array<string,bool>>
	 */
	private static function allowed_description_html() {
		$allowed = array();
		$tags    = array(
			'p',
			'h1',
			'h2',
			'h3',
			'h4',
			'h5',
			'h6',
			'strong',
			'em',
			's',
			'u',
			'sub',
			'sup',
			'code',
			'pre',
			'blockquote',
			'ul',
			'ol',
			'li',
			'hr',
			'br',
		);
		foreach ( $tags as $tag ) {
			$allowed[ $tag ] = array();
		}
		$allowed['a'] = array(
			'href'   => true,
			'title'  => true,
			'target' => true,
			'rel'    => true,
		);
		return $allowed;
	}
}
