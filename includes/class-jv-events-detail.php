<?php
/**
 * The single-event detail view.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds and renders the event detail page.
 *
 * The view is a sequence of sections (description, facts, location,
 * organizer, actions), each rendered by its own template so a theme can
 * override one part without copying the rest. Settings decide which
 * sections show and in which order; filters let developers add, remove or
 * reorder them and add rows to the facts table.
 *
 * It also improves the page around the view: the document title and
 * canonical URL name the event, a schema.org Event block is printed for
 * search engines, and `?jv_ics=<id>` serves an .ics calendar file.
 */
class JV_Events_Detail {

	const SCRIPT_HANDLE = 'juntavio-events-detail';

	/**
	 * Sections in their default order. The header (title) always renders.
	 */
	const SECTIONS = array( 'description', 'facts', 'location', 'organizer', 'actions' );

	/**
	 * Event loaded for the current request (for title, canonical and JSON-LD).
	 *
	 * @var array<string,mixed>|null
	 */
	private static $current = null;

	/**
	 * Hooks the page-level integrations.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_serve_ics' ), 1 );
		add_action( 'wp', array( __CLASS__, 'detect_current' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'filter_title' ) );
		add_filter( 'get_canonical_url', array( __CLASS__, 'filter_canonical' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_json_ld' ) );
	}

	/**
	 * Registers the small front-end script (map loading, copy and share).
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_script(
			self::SCRIPT_HANDLE,
			JV_EVENTS_URL . 'assets/detail.js',
			array(),
			JV_EVENTS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/*
	 * ---------------------------------------------------------------------
	 * Rendering
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Renders the detail view for a requested event id.
	 *
	 * @param string              $id   Event id from the `jv_event` query var.
	 * @param array<string,mixed> $args Display arguments of the element.
	 * @return string
	 */
	public static function render( $id, array $args ) {
		$args = self::normalize_args( $args );
		$data = self::fetch( $id, $args );

		$back = self::back( $args );

		if ( is_wp_error( $data ) ) {
			$error_data = $data->get_error_data();
			$status     = is_array( $error_data ) && isset( $error_data['status'] ) ? (int) $error_data['status'] : 0;
			if ( 404 === $status ) {
				return self::not_found( $back, $args );
			}
			return self::back_html( $back, $args ) . JV_Events_Render::admin_notice(
				sprintf(
					/* translators: %s: error message from the API. */
					__( 'Juntavio Events could not load this event: %s', 'juntavio-events' ),
					$data->get_error_message()
				)
			);
		}

		if ( empty( $data ) ) {
			return self::not_found( $back, $args );
		}

		wp_enqueue_script( self::SCRIPT_HANDLE );

		$jv         = self::view( $data, $args );
		$jv['back'] = $back;

		return JV_Events_Templates::render( 'detail', $jv, $args );
	}

	/**
	 * Loads an event (cached) and returns its `data` object.
	 *
	 * @param string              $id   Event id.
	 * @param array<string,mixed> $args Display arguments (locale, cache_ttl).
	 * @return array<string,mixed>|WP_Error Event, empty array when missing, or error.
	 */
	public static function fetch( $id, array $args = array() ) {
		$id = self::sanitize_id( $id );
		if ( '' === $id ) {
			return array();
		}

		$data = JV_Events_Cache::get_event(
			$id,
			JV_Events_Render::resolve_locale( $args ),
			JV_Events_Render::cache_ttl( $args )
		);
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		return isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : array();
	}

	/**
	 * Cleans an event id from a URL (Juntavio ids are short alphanumeric).
	 *
	 * @param mixed $id Raw id.
	 * @return string
	 */
	public static function sanitize_id( $id ) {
		$id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id );
		return substr( (string) $id, 0, 64 );
	}

	/**
	 * Fills in defaults for the detail options.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return array<string,mixed>
	 */
	public static function normalize_args( array $args ) {
		$args['detail_style']   = ( isset( $args['detail_style'] ) && 'card' === $args['detail_style'] ) ? 'card' : 'page';
		$args['detail_heading'] = ( isset( $args['detail_heading'] ) && 'h1' === $args['detail_heading'] ) ? 'h1' : 'h2';
		$args['detail_back']    = ( isset( $args['detail_back'] ) && in_array( $args['detail_back'], array( 'link', 'none' ), true ) ) ? $args['detail_back'] : 'breadcrumb';

		if ( isset( $args['detail_sections'] ) && is_array( $args['detail_sections'] ) ) {
			$args['detail_sections'] = array_values( array_intersect( array_map( 'strval', $args['detail_sections'] ), self::SECTIONS ) );
		} else {
			$args['detail_sections'] = self::SECTIONS;
		}

		return $args;
	}

	/**
	 * The sections to render, in order, after filters.
	 *
	 * @param array<string,mixed> $jv   View model.
	 * @param array<string,mixed> $args Display arguments.
	 * @return array<int,string>
	 */
	public static function sections( array $jv, array $args ) {
		/**
		 * Filters which detail sections render, and in which order.
		 *
		 * Each entry is a template name under `templates/detail/`. Add your own
		 * by returning a new name and creating `yourtheme/juntavio-events/detail/<name>.php`.
		 *
		 * @param array<int,string>   $sections Section names.
		 * @param array<string,mixed> $jv       View model.
		 * @param array<string,mixed> $args     Display arguments.
		 */
		$sections = (array) apply_filters( 'juntavio_events_detail_sections', $args['detail_sections'], $jv, $args );

		return array_values(
			array_filter(
				array_map( 'sanitize_key', $sections ),
				static function ( $name ) {
					return '' !== $name;
				}
			)
		);
	}

	/**
	 * Builds the view model the templates read.
	 *
	 * @param array<string,mixed> $event Event from the detail endpoint.
	 * @param array<string,mixed> $args  Display arguments.
	 * @return array<string,mixed>
	 */
	public static function view( array $event, array $args ) {
		$locale       = JV_Events_Render::resolve_locale( $args );
		$category_map = JV_Events_Render::category_map( $locale );
		$category_id  = isset( $event['categoryId'] ) ? (int) $event['categoryId'] : 0;
		$title        = isset( $event['title'] ) ? (string) $event['title'] : '';
		$page_url     = self::page_url( $event );

		list( $lead_html, $body_html ) = self::split_description(
			isset( $event['descriptionHtml'] ) ? (string) $event['descriptionHtml'] : ''
		);

		$show_image = ! isset( $args['show_image'] ) || ! empty( $args['show_image'] );

		$jv = array(
			'event'       => $event,
			'id'          => isset( $event['id'] ) ? (string) $event['id'] : '',
			'title'       => $title,
			'style'       => $args['detail_style'],
			'heading_tag' => $args['detail_heading'],
			'section_tag' => 'h1' === $args['detail_heading'] ? 'h2' : 'h3',
			'lead_html'   => $lead_html,
			'body_html'   => $body_html,
			'image'       => ( $show_image && ! empty( $event['image'] ) ) ? (string) $event['image'] : '',
			'when'        => self::format_range( $event ),
			'category'    => ( $category_id && isset( $category_map[ $category_id ] ) ) ? $category_map[ $category_id ] : '',
			'is_free'     => ! empty( $event['isFree'] ),
			'page_url'    => $page_url,
			'location'    => self::location( $event ),
			'organizer'   => self::organizer( $event ),
			'external'    => isset( $event['externalLink'] ) ? (string) $event['externalLink'] : '',
			'ics_url'     => empty( $event['startDateTime'] ) ? '' : add_query_arg( 'jv_ics', rawurlencode( (string) $event['id'] ), $page_url ),
			'share'       => self::share_links( $title, $page_url ),
		);

		$jv['sections'] = $args['detail_sections'];
		$jv['facts']    = self::facts( $jv, $args );

		/**
		 * Filters the detail view model before it is rendered.
		 *
		 * @param array<string,mixed> $jv    View model.
		 * @param array<string,mixed> $event Raw event from the API.
		 * @param array<string,mixed> $args  Display arguments.
		 */
		return (array) apply_filters( 'juntavio_events_detail_view', $jv, $event, $args );
	}

	/**
	 * Splits the description into a lead (first paragraph) and the rest.
	 *
	 * @param string $html Sanitized description HTML from the API.
	 * @return array{0:string,1:string} Lead HTML and body HTML, both kses-filtered.
	 */
	private static function split_description( $html ) {
		$html = trim( wp_kses( $html, JV_Events_Render::allowed_description_html(), array( 'http', 'https', 'mailto', 'tel' ) ) );
		if ( '' === $html ) {
			return array( '', '' );
		}

		// Only lift the first paragraph out as a lead when more text follows;
		// a one-paragraph description stays regular body text.
		if ( preg_match( '#^<p>(.*?)</p>#s', $html, $m ) && '' !== trim( wp_strip_all_tags( $m[1] ) ) ) {
			$rest = trim( substr( $html, strlen( $m[0] ) ) );
			if ( '' !== trim( wp_strip_all_tags( $rest ) ) ) {
				return array( $m[1], $rest );
			}
		}

		return array( '', $html );
	}

	/**
	 * The facts table rows: date, category, admission.
	 *
	 * @param array<string,mixed> $jv   View model.
	 * @param array<string,mixed> $args Display arguments.
	 * @return array<int,array{key:string,label:string,value_html:string}>
	 */
	private static function facts( array $jv, array $args ) {
		$rows = array();

		if ( '' !== $jv['when'] ) {
			$rows[] = array(
				'key'        => 'date',
				'label'      => __( 'Date', 'juntavio-events' ),
				'value_html' => esc_html( $jv['when'] ),
			);
		}
		if ( '' !== $jv['category'] ) {
			$rows[] = array(
				'key'        => 'category',
				'label'      => __( 'Category', 'juntavio-events' ),
				'value_html' => esc_html( $jv['category'] ),
			);
		}
		if ( $jv['is_free'] ) {
			$rows[] = array(
				'key'        => 'admission',
				'label'      => __( 'Admission', 'juntavio-events' ),
				'value_html' => esc_html__( 'Free', 'juntavio-events' ),
			);
		}

		// Without a location section, name the venue here instead.
		if ( ! in_array( 'location', $jv['sections'], true ) && '' !== $jv['location']['line'] ) {
			$rows[] = array(
				'key'        => 'location',
				'label'      => __( 'Location', 'juntavio-events' ),
				'value_html' => esc_html( $jv['location']['line'] ),
			);
		}

		/**
		 * Filters the rows of the detail facts table.
		 *
		 * Each row is `array( 'key' => 'price', 'label' => 'Price', 'value_html' => '…' )`.
		 * `value_html` must already be escaped.
		 *
		 * @param array<int,array<string,string>> $rows Rows.
		 * @param array<string,mixed>             $jv   View model.
		 * @param array<string,mixed>             $args Display arguments.
		 */
		return (array) apply_filters( 'juntavio_events_detail_facts', $rows, $jv, $args );
	}

	/**
	 * Formats the start, or the start-to-end range, in the site's time zone.
	 *
	 * Same day: "21 November 2026, 11:45 – 14:00". Several days:
	 * "21 November 2026, 11:45 – 23 November 2026, 18:00".
	 *
	 * @param array<string,mixed> $event Event.
	 * @return string
	 */
	public static function format_range( array $event ) {
		$start = empty( $event['startDateTime'] ) ? false : strtotime( (string) $event['startDateTime'] );
		if ( ! $start ) {
			return '';
		}
		$end = empty( $event['endDateTime'] ) ? false : strtotime( (string) $event['endDateTime'] );

		$date_format = (string) get_option( 'date_format' );
		$time_format = (string) get_option( 'time_format' );

		/* translators: 1: date, 2: time. */
		$date_time = __( '%1$s, %2$s', 'juntavio-events' );
		$start_str = sprintf( $date_time, wp_date( $date_format, $start ), wp_date( $time_format, $start ) );

		if ( ! $end || $end <= $start ) {
			return $start_str;
		}

		$same_day = wp_date( 'Y-m-d', $start ) === wp_date( 'Y-m-d', $end );
		$end_str  = $same_day
			? wp_date( $time_format, $end )
			: sprintf( $date_time, wp_date( $date_format, $end ), wp_date( $time_format, $end ) );

		/* translators: 1: start, 2: end. */
		return sprintf( __( '%1$s – %2$s', 'juntavio-events' ), $start_str, $end_str );
	}

	/**
	 * Location data, map link and map embed.
	 *
	 * @param array<string,mixed> $event Event.
	 * @return array<string,mixed>
	 */
	private static function location( array $event ) {
		$name    = isset( $event['location'] ) ? trim( (string) $event['location'] ) : '';
		$address = isset( $event['address'] ) ? trim( (string) $event['address'] ) : '';
		$lat     = ( isset( $event['lat'] ) && is_numeric( $event['lat'] ) ) ? (float) $event['lat'] : null;
		$lng     = ( isset( $event['lng'] ) && is_numeric( $event['lng'] ) ) ? (float) $event['lng'] : null;

		$location = array(
			'name'     => $name,
			'address'  => $address,
			'line'     => trim( $name . ( '' !== $name && '' !== $address ? ', ' : '' ) . $address ),
			'lat'      => $lat,
			'lng'      => $lng,
			'map_url'  => '',
			'map_html' => '',
		);

		if ( '' === $location['line'] && null === $lat ) {
			return $location;
		}

		$location['map_url']  = JV_Events_Map::link_url( $location );
		$location['map_html'] = JV_Events_Map::embed_html( $location );

		return $location;
	}

	/**
	 * Organizer data from the event's `user.profile`.
	 *
	 * @param array<string,mixed> $event Event.
	 * @return array<string,mixed>
	 */
	private static function organizer( array $event ) {
		$profile = ( isset( $event['user']['profile'] ) && is_array( $event['user']['profile'] ) ) ? $event['user']['profile'] : array();

		$socials = array();
		foreach (
			array(
				'facebook'  => 'Facebook',
				'instagram' => 'Instagram',
				'youtube'   => 'YouTube',
				'tiktok'    => 'TikTok',
			) as $key => $label
		) {
			if ( ! empty( $profile[ $key ] ) && wp_http_validate_url( (string) $profile[ $key ] ) ) {
				$socials[] = array(
					'label' => $label,
					'url'   => (string) $profile[ $key ],
				);
			}
		}

		return array(
			'name'    => isset( $profile['name'] ) ? (string) $profile['name'] : '',
			'image'   => isset( $profile['image'] ) ? (string) $profile['image'] : '',
			'website' => ( ! empty( $profile['website'] ) && wp_http_validate_url( (string) $profile['website'] ) ) ? (string) $profile['website'] : '',
			'socials' => $socials,
		);
	}

	/**
	 * Plain share links (no third-party scripts). The template adds a "Copy
	 * link" button and, where supported, the device's native share sheet.
	 *
	 * @param string $title    Event title.
	 * @param string $page_url Detail URL.
	 * @return array<int,array{key:string,label:string,url:string}>
	 */
	private static function share_links( $title, $page_url ) {
		$links = array(
			array(
				'key'   => 'email',
				'label' => __( 'Email', 'juntavio-events' ),
				'url'   => 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $page_url ),
			),
			array(
				'key'   => 'whatsapp',
				'label' => 'WhatsApp',
				'url'   => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $page_url ),
			),
			array(
				'key'   => 'facebook',
				'label' => 'Facebook',
				'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $page_url ),
			),
		);

		/**
		 * Filters the share links on the detail page.
		 *
		 * @param array<int,array<string,string>> $links    Links with key, label and url.
		 * @param string                          $title    Event title.
		 * @param string                          $page_url Detail URL.
		 */
		return (array) apply_filters( 'juntavio_events_share_links', $links, $title, $page_url );
	}

	/**
	 * The detail page's own URL: the current page with only `jv_event` set.
	 *
	 * @param array<string,mixed> $event Event.
	 * @return string
	 */
	private static function page_url( array $event ) {
		$base = is_singular() ? get_permalink() : home_url( '/' );
		if ( ! $base ) {
			$base = home_url( '/' );
		}
		return add_query_arg( 'jv_event', rawurlencode( isset( $event['id'] ) ? (string) $event['id'] : '' ), $base );
	}

	/**
	 * The back link or breadcrumb target.
	 *
	 * @param array<string,mixed> $args Display arguments.
	 * @return array{type:string,url:string,label:string}
	 */
	private static function back( array $args ) {
		$url   = ! empty( $args['list_url'] ) ? (string) $args['list_url'] : remove_query_arg( array( 'jv_event', 'jv_ics' ) );
		$label = __( 'Events', 'juntavio-events' );

		$post_id = url_to_postid( $url );
		if ( ! $post_id && empty( $args['list_url'] ) && is_singular() ) {
			$post_id = get_the_ID();
		}
		if ( $post_id ) {
			$label = get_the_title( $post_id );
		}

		return array(
			'type'  => $args['detail_back'],
			'url'   => $url,
			'label' => $label,
		);
	}

	/**
	 * Renders only the back link (used for error states).
	 *
	 * @param array<string,string> $back Back link data.
	 * @param array<string,mixed>  $args Display arguments.
	 * @return string
	 */
	private static function back_html( array $back, array $args ) {
		return JV_Events_Templates::render(
			'detail/back',
			array(
				'back'  => $back,
				'title' => '',
			),
			$args
		);
	}

	/**
	 * The "not found" state.
	 *
	 * @param array<string,string> $back Back link data.
	 * @param array<string,mixed>  $args Display arguments.
	 * @return string
	 */
	private static function not_found( array $back, array $args ) {
		return self::back_html( $back, $args )
			. '<p class="jv-events__empty">' . esc_html__( 'This event could not be found.', 'juntavio-events' ) . '</p>';
	}

	/*
	 * ---------------------------------------------------------------------
	 * Page integration: title, canonical URL, JSON-LD
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Loads the requested event early when this page holds an events element.
	 *
	 * @return void
	 */
	public static function detect_current() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display selector.
		$id = isset( $_GET['jv_event'] ) ? self::sanitize_id( sanitize_text_field( wp_unslash( $_GET['jv_event'] ) ) ) : '';
		if ( '' === $id || ! is_singular() || ! JV_Events_Settings::is_configured() || ! self::page_has_element() ) {
			return;
		}

		$event = self::fetch( $id );
		if ( ! is_wp_error( $event ) && ! empty( $event ) ) {
			self::$current = $event;
		}
	}

	/**
	 * Whether the current post contains the block or shortcode (also inside
	 * Elementor data).
	 *
	 * @return bool
	 */
	private static function page_has_element() {
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		if ( has_block( 'juntavio/events', $post ) || has_shortcode( $post->post_content, 'juntavio_events' ) ) {
			return true;
		}
		$elementor = (string) get_post_meta( $post->ID, '_elementor_data', true );
		return false !== strpos( $elementor, 'juntavio_events' ) || false !== strpos( $elementor, 'juntavio\\/events' );
	}

	/**
	 * Puts the event title into the document title.
	 *
	 * @param array<string,string> $parts Title parts.
	 * @return array<string,string>
	 */
	public static function filter_title( $parts ) {
		if ( self::$current && ! empty( self::$current['title'] ) ) {
			$parts['title'] = (string) self::$current['title'];
		}
		return $parts;
	}

	/**
	 * Keeps the event id in the canonical URL so each event is its own page
	 * for search engines.
	 *
	 * @param string $url Canonical URL.
	 * @return string
	 */
	public static function filter_canonical( $url ) {
		if ( self::$current && ! empty( self::$current['id'] ) ) {
			return add_query_arg( 'jv_event', rawurlencode( (string) self::$current['id'] ), $url );
		}
		return $url;
	}

	/**
	 * Prints schema.org Event data for search engines.
	 *
	 * @return void
	 */
	public static function print_json_ld() {
		if ( ! self::$current ) {
			return;
		}
		$event = self::$current;

		$data = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'name'                => isset( $event['title'] ) ? (string) $event['title'] : '',
			'startDate'           => isset( $event['startDateTime'] ) ? (string) $event['startDateTime'] : '',
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'isAccessibleForFree' => ! empty( $event['isFree'] ),
			'url'                 => self::page_url( $event ),
		);
		if ( ! empty( $event['endDateTime'] ) ) {
			$data['endDate'] = (string) $event['endDateTime'];
		}
		if ( ! empty( $event['descriptionText'] ) ) {
			$data['description'] = wp_html_excerpt( (string) $event['descriptionText'], 500, '…' );
		}
		if ( ! empty( $event['image'] ) ) {
			$data['image'] = array( (string) $event['image'] );
		}
		if ( ! empty( $event['location'] ) || ! empty( $event['address'] ) ) {
			$place = array(
				'@type'   => 'Place',
				'name'    => ! empty( $event['location'] ) ? (string) $event['location'] : (string) $event['address'],
				'address' => ! empty( $event['address'] ) ? (string) $event['address'] : (string) $event['location'],
			);
			if ( isset( $event['lat'], $event['lng'] ) && is_numeric( $event['lat'] ) && is_numeric( $event['lng'] ) ) {
				$place['geo'] = array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => (float) $event['lat'],
					'longitude' => (float) $event['lng'],
				);
			}
			$data['location'] = $place;
		}
		if ( ! empty( $event['user']['profile']['name'] ) ) {
			$organizer = array(
				'@type' => 'Organization',
				'name'  => (string) $event['user']['profile']['name'],
			);
			if ( ! empty( $event['user']['profile']['website'] ) ) {
				$organizer['url'] = (string) $event['user']['profile']['website'];
			}
			$data['organizer'] = $organizer;
		}

		/**
		 * Filters the schema.org Event data printed on detail pages. Return an
		 * empty array to print nothing (e.g. when an SEO plugin handles it).
		 *
		 * @param array<string,mixed> $data  JSON-LD data.
		 * @param array<string,mixed> $event Event from the API.
		 */
		$data = (array) apply_filters( 'juntavio_events_json_ld', $data, $event );
		if ( empty( $data ) ) {
			return;
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
	}

	/*
	 * ---------------------------------------------------------------------
	 * Calendar file
	 * ---------------------------------------------------------------------
	 */

	/**
	 * Serves `?jv_ics=<id>` as an .ics file.
	 *
	 * @return void
	 */
	public static function maybe_serve_ics() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only download.
		$id = isset( $_GET['jv_ics'] ) ? self::sanitize_id( sanitize_text_field( wp_unslash( $_GET['jv_ics'] ) ) ) : '';
		if ( '' === $id || ! JV_Events_Settings::is_configured() ) {
			return;
		}

		$event = self::fetch( $id );
		if ( is_wp_error( $event ) || empty( $event ) || empty( $event['startDateTime'] ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}

		$ics = self::ics( $event, self::page_url( $event ) );

		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( sanitize_title( (string) $event['title'] ) . '.ics' ) . '"' );
		echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/calendar body, values escaped per RFC 5545 in ics().
		exit;
	}

	/**
	 * Builds an RFC 5545 calendar file for one event.
	 *
	 * @param array<string,mixed> $event Event.
	 * @param string              $url   Detail page URL.
	 * @return string
	 */
	public static function ics( array $event, $url ) {
		$utc  = static function ( $value ) {
			$ts = strtotime( (string) $value );
			return $ts ? gmdate( 'Ymd\THis\Z', $ts ) : '';
		};
		$text = static function ( $value ) {
			$value = str_replace( array( '\\', ';', ',', "\r\n", "\n", "\r" ), array( '\\\\', '\;', '\,', '\n', '\n', '\n' ), (string) $value );
			return $value;
		};

		$location = trim(
			( isset( $event['location'] ) ? (string) $event['location'] : '' )
			. ( ! empty( $event['location'] ) && ! empty( $event['address'] ) ? ', ' : '' )
			. ( isset( $event['address'] ) ? (string) $event['address'] : '' )
		);

		$lines = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Juntavio Events//WordPress//EN',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'BEGIN:VEVENT',
			'UID:' . $text( (string) $event['id'] ) . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
			'DTSTART:' . $utc( $event['startDateTime'] ),
		);
		if ( ! empty( $event['endDateTime'] ) ) {
			$lines[] = 'DTEND:' . $utc( $event['endDateTime'] );
		}
		$lines[] = 'SUMMARY:' . $text( isset( $event['title'] ) ? $event['title'] : '' );
		if ( '' !== $location ) {
			$lines[] = 'LOCATION:' . $text( $location );
		}
		if ( isset( $event['lat'], $event['lng'] ) && is_numeric( $event['lat'] ) && is_numeric( $event['lng'] ) ) {
			$lines[] = 'GEO:' . (float) $event['lat'] . ';' . (float) $event['lng'];
		}
		if ( ! empty( $event['descriptionText'] ) ) {
			$lines[] = 'DESCRIPTION:' . $text( wp_html_excerpt( (string) $event['descriptionText'], 1000, '…' ) . "\n\n" . $url );
		}
		$lines[] = 'URL:' . $url;
		$lines[] = 'END:VEVENT';
		$lines[] = 'END:VCALENDAR';

		// Fold lines longer than 75 octets (RFC 5545, 3.1).
		$folded = array();
		foreach ( $lines as $line ) {
			$length = strlen( $line );
			while ( $length > 75 ) {
				$cut = 75;
				// Do not split a multi-byte UTF-8 character.
				while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
					--$cut;
				}
				$folded[] = substr( $line, 0, $cut );
				$line     = ' ' . substr( $line, $cut );
				$length   = strlen( $line );
			}
			$folded[] = $line;
		}

		return implode( "\r\n", $folded ) . "\r\n";
	}
}
