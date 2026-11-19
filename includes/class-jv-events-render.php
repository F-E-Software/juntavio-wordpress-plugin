<?php
/**
 * Shared HTML rendering for the Juntavio Events block and shortcode.
 *
 * @package JuntavioEvents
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
				__( 'Juntavio Events: add your API key under Settings → Juntavio Events.', 'juntavio-events' )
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

		// Visitor-facing filters: let the reader's selection override the block's
		// configured query before it is turned into API parameters.
		$user_filters = ( isset( $args['user_filters'] ) && is_array( $args['user_filters'] ) ) ? $args['user_filters'] : array();
		$selected     = self::apply_user_filters( $user_filters, $args );

		$params = self::build_params( $args );
		$data   = JV_Events_Cache::get_events( $params, self::cache_ttl( $args ) );

		$locale       = isset( $params['locale'] ) ? $params['locale'] : 'en';
		$filters_html = empty( $user_filters ) ? '' : self::filter_bar( $user_filters, $selected, $locale );

		if ( is_wp_error( $data ) ) {
			return $filters_html . self::admin_notice(
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Juntavio Events could not load: %s', 'juntavio-events' ),
					$data->get_error_message()
				)
			);
		}

		$events = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		if ( empty( $events ) ) {
			return $filters_html . '<p class="jv-events__empty">' . esc_html__( 'No matching events.', 'juntavio-events' ) . '</p>';
		}

		$category_map = self::category_map( $locale );

		$cards = '';
		foreach ( $events as $event ) {
			if ( is_array( $event ) ) {
				$cards .= self::card( $event, $args, $category_map, $enable_detail );
			}
		}

		return $filters_html . '<div class="jv-events__grid">' . $cards . '</div>';
	}

	/**
	 * Reads the visitor's filter selection from the query string and folds it
	 * into $args, returning the selection so the filter bar can reflect it.
	 *
	 * A hidden `jv_filtered` marker distinguishes "submitted with nothing
	 * checked" (which should clear a filter) from "not submitted yet" (which
	 * should leave the block's own configuration untouched).
	 *
	 * @param array<int,string>   $user_filters Enabled filter keys.
	 * @param array<string,mixed> $args         Display arguments (modified in place).
	 * @return array{categories:array<int,int>,date:string,free:bool}
	 */
	private static function apply_user_filters( array $user_filters, array &$args ) {
		$selected = array(
			'categories' => array(),
			'date'       => '',
			'free'       => false,
		);

		if ( empty( $user_filters ) ) {
			return $selected;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filters, no state change.
		if ( ! isset( $_GET['jv_filtered'] ) ) {
			return $selected;
		}

		if ( in_array( 'categories', $user_filters, true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter.
			$raw                    = isset( $_GET['jv_cat'] ) ? array_map( 'absint', (array) wp_unslash( $_GET['jv_cat'] ) ) : array();
			$ids                    = array_values( array_filter( $raw ) );
			$selected['categories'] = $ids;
			$args['categories']     = implode( ',', $ids );
		}

		if ( in_array( 'date', $user_filters, true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter.
			$selected['date'] = isset( $_GET['jv_date'] ) ? sanitize_text_field( wp_unslash( $_GET['jv_date'] ) ) : '';
			$args['date']     = $selected['date'];
		}

		if ( in_array( 'free', $user_filters, true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display filter.
			$selected['free'] = isset( $_GET['jv_free'] );
			$args['free']     = $selected['free'];
		}

		return $selected;
	}

	/**
	 * Renders the visitor filter bar as a GET form above the grid.
	 *
	 * @param array<int,string>                                      $user_filters Enabled filter keys.
	 * @param array{categories:array<int,int>,date:string,free:bool} $selected     Current selection.
	 * @param string                                                 $locale       Locale for category titles.
	 * @return string
	 */
	private static function filter_bar( array $user_filters, array $selected, $locale ) {
		$action = get_permalink();
		if ( ! $action ) {
			$action = remove_query_arg( array( 'jv_event', 'jv_cat', 'jv_date', 'jv_free', 'jv_filtered' ) );
		}

		$html  = '<form class="jv-events__filters" method="get" action="' . esc_url( $action ) . '">';
		$html .= '<input type="hidden" name="jv_filtered" value="1" />';

		if ( in_array( 'categories', $user_filters, true ) ) {
			$map = self::category_map( $locale );
			if ( ! empty( $map ) ) {
				$chosen = array_map( 'strval', $selected['categories'] );
				$html  .= '<fieldset class="jv-events__filter-group"><legend>' . esc_html__( 'Categories', 'juntavio-events' ) . '</legend>';
				$html  .= '<div class="jv-events__chips">';
				foreach ( $map as $id => $title ) {
					$checked = in_array( (string) $id, $chosen, true ) ? ' checked' : '';
					$html   .= '<label class="jv-events__chip"><input type="checkbox" name="jv_cat[]" value="' . esc_attr( $id ) . '"' . $checked . ' /><span>' . esc_html( $title ) . '</span></label>';
				}
				$html .= '</div></fieldset>';
			}
		}

		if ( in_array( 'date', $user_filters, true ) ) {
			$html .= '<div class="jv-events__filter"><label for="jv-events-date">' . esc_html__( 'Date', 'juntavio-events' ) . '</label>';
			$html .= '<select id="jv-events-date" name="jv_date">';
			foreach ( self::date_options() as $value => $label ) {
				$is_sel = ( $selected['date'] === $value ) ? ' selected' : '';
				$html  .= '<option value="' . esc_attr( $value ) . '"' . $is_sel . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select></div>';
		}

		if ( in_array( 'free', $user_filters, true ) ) {
			$checked = $selected['free'] ? ' checked' : '';
			$html   .= '<label class="jv-events__chip jv-events__chip--standalone"><input type="checkbox" name="jv_free" value="1"' . $checked . ' /><span>'
				. esc_html__( 'Free only', 'juntavio-events' ) . '</span></label>';
		}

		$html .= '<div class="jv-events__filter-actions">';
		$html .= '<button type="submit" class="jv-events__filter-submit jv-events__button">' . esc_html__( 'Filter', 'juntavio-events' ) . '</button>';
		$html .= '<a class="jv-events__filter-reset" href="' . esc_url( $action ) . '">' . esc_html__( 'Reset', 'juntavio-events' ) . '</a>';
		$html .= '</div></form>';

		return $html;
	}

	/**
	 * The date presets offered to visitors, as value => label.
	 *
	 * @return array<string,string>
	 */
	private static function date_options() {
		return array(
			''             => __( 'Any date', 'juntavio-events' ),
			'today'        => __( 'Today', 'juntavio-events' ),
			'tomorrow'     => __( 'Tomorrow', 'juntavio-events' ),
			'this_week'    => __( 'This week', 'juntavio-events' ),
			'this_weekend' => __( 'This weekend', 'juntavio-events' ),
			'next_week'    => __( 'Next week', 'juntavio-events' ),
			'next_weekend' => __( 'Next weekend', 'juntavio-events' ),
			'this_month'   => __( 'This month', 'juntavio-events' ),
		);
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
			if ( 'custom_date' === $args['date'] ) {
				// Only send a custom date the API can use; without one, show all dates.
				$day = isset( $args['customDate'] ) ? (string) $args['customDate'] : '';
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
					$params['date']       = 'custom_date';
					$params['customDate'] = $day;
				}
			} else {
				$params['date'] = $args['date'];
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
			// Detail links open on this page, or on another page that holds an
			// events element (e.g. a landing-page teaser linking to /events/).
			$base = ! empty( $args['detail_url'] ) ? (string) $args['detail_url'] : false;
			$href = add_query_arg( 'jv_event', $event_id, $base );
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
			$meta[] = '<span class="jv-events__badge">' . esc_html__( 'Free', 'juntavio-events' ) . '</span>';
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
	 * The element's own cache duration, or null for the site setting.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return int|null Seconds (at least 60), or null.
	 */
	private static function cache_ttl( array $args ) {
		$ttl = isset( $args['cache_ttl'] ) ? (int) $args['cache_ttl'] : 0;
		return $ttl > 0 ? max( 60, $ttl ) : null;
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
		$data   = JV_Events_Cache::get_event( $id, $locale, self::cache_ttl( $args ) );
		$back   = self::back_link();

		if ( is_wp_error( $data ) ) {
			$error_data = $data->get_error_data();
			$status     = is_array( $error_data ) && isset( $error_data['status'] ) ? (int) $error_data['status'] : 0;
			if ( 404 === $status ) {
				return $back . '<p class="jv-events__empty">' . esc_html__( 'This event could not be found.', 'juntavio-events' ) . '</p>';
			}
			return $back . self::admin_notice(
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Juntavio Events could not load this event: %s', 'juntavio-events' ),
					$data->get_error_message()
				)
			);
		}

		$event = isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
		if ( empty( $event ) ) {
			return $back . '<p class="jv-events__empty">' . esc_html__( 'This event could not be found.', 'juntavio-events' ) . '</p>';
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
			. esc_html__( '← Back to events', 'juntavio-events' ) . '</a></p>';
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
			$pills[] = '<span class="jv-events__badge">' . esc_html__( 'Free', 'juntavio-events' ) . '</span>';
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
					. esc_html__( 'View map', 'juntavio-events' ) . '</a>';
			}
			$html .= '</p>';
		}

		if ( '' !== $desc_html ) {
			$html .= '<div class="jv-events__description">'
				. wp_kses( $desc_html, self::allowed_description_html(), array( 'http', 'https', 'mailto', 'tel' ) )
				. '</div>';
		}

		if ( '' !== $external ) {
			$html .= '<p class="jv-events__cta"><a class="jv-events__external jv-events__button" href="' . esc_url( $external ) . '" target="_blank" rel="noopener noreferrer">'
				. esc_html__( 'Visit event page', 'juntavio-events' ) . '</a></p>';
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
