<?php
/**
 * HTTP client for the Juntavio public events API.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Talks to `/api/public/v1` with a Bearer key and turns every failure mode
 * (network, auth, rate limit, malformed body) into a WP_Error so callers only
 * ever branch on `is_wp_error()`.
 */
class JV_Events_Client {

	/**
	 * Base URL, without a trailing slash.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * Bearer API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Constructor.
	 *
	 * @param string $base_url API base URL.
	 * @param string $api_key  Bearer API key.
	 */
	public function __construct( $base_url, $api_key ) {
		$this->base_url = untrailingslashit( (string) $base_url );
		$this->api_key  = (string) $api_key;
	}

	/**
	 * Fetches an event listing.
	 *
	 * @param array<string,mixed> $params Query parameters (see the API docs).
	 * @return array<string,mixed>|WP_Error Decoded body on success, WP_Error otherwise.
	 */
	public function get_events( array $params = array() ) {
		$response = $this->request( '/events', $params );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $response['body'];
	}

	/**
	 * Fetches a single event by id (requires the `events:detail` scope).
	 *
	 * @param string $id     Event id.
	 * @param string $locale Locale for translations.
	 * @return array<string,mixed>|WP_Error Decoded body on success, WP_Error otherwise.
	 */
	public function get_event( $id, $locale = 'en' ) {
		$response = $this->request( '/events/' . rawurlencode( (string) $id ), array( 'locale' => $locale ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $response['body'];
	}

	/**
	 * Fetches the category reference list.
	 *
	 * @param string $locale Locale for category titles.
	 * @return array<string,mixed>|WP_Error Decoded body on success, WP_Error otherwise.
	 */
	public function get_categories( $locale = 'en' ) {
		$response = $this->request( '/categories', array( 'locale' => $locale ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $response['body'];
	}

	/**
	 * Fetches the city the key is bound to (name, slug, logo, time zone).
	 *
	 * @return array<string,mixed>|WP_Error Decoded body on success, WP_Error otherwise.
	 */
	public function get_city() {
		$response = $this->request( '/city' );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		return $response['body'];
	}

	/**
	 * Runs a cheap request to verify the key works.
	 *
	 * @return array{total:int,rate_remaining:?int}|WP_Error
	 */
	public function test_connection() {
		if ( '' === $this->api_key ) {
			return new WP_Error( 'jv_no_key', __( 'No API key is configured yet.', 'juntavio-events' ) );
		}

		$response = $this->request( '/events', array( 'limit' => 1 ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body  = $response['body'];
		$total = isset( $body['pagination']['total'] ) ? (int) $body['pagination']['total'] : 0;
		$rate  = isset( $response['headers']['x-ratelimit-remaining'] )
			? (int) $response['headers']['x-ratelimit-remaining']
			: null;

		return array(
			'total'          => $total,
			'rate_remaining' => $rate,
		);
	}

	/**
	 * Performs a GET request and normalizes the outcome.
	 *
	 * @param string              $path   Path under the base URL, starting with "/".
	 * @param array<string,mixed> $params Query parameters.
	 * @return array{code:int,body:array<string,mixed>,headers:array<string,string>}|WP_Error
	 */
	private function request( $path, array $params = array() ) {
		if ( '' === $this->base_url ) {
			return new WP_Error( 'jv_no_base_url', __( 'No API base URL is configured.', 'juntavio-events' ) );
		}
		if ( '' === $this->api_key ) {
			return new WP_Error( 'jv_no_key', __( 'No API key is configured.', 'juntavio-events' ) );
		}

		$url = $this->base_url . $path;
		if ( ! empty( $params ) ) {
			$url = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $params ) ), $url );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 10,
				'user-agent' => 'JuntavioEventsWP/' . JV_EVENTS_VERSION . '; ' . home_url( '/' ),
				'headers'    => array(
					'Authorization' => 'Bearer ' . $this->api_key,
					'Accept'        => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'jv_network',
				sprintf(
					/* translators: %s: underlying network error message. */
					__( 'Could not reach the Juntavio API: %s', 'juntavio-events' ),
					$response->get_error_message()
				)
			);
		}

		$code    = (int) wp_remote_retrieve_response_code( $response );
		$raw     = wp_remote_retrieve_body( $response );
		$headers = wp_remote_retrieve_headers( $response );
		$headers = is_object( $headers ) && method_exists( $headers, 'getAll' ) ? $headers->getAll() : (array) $headers;
		$decoded = json_decode( $raw, true );

		if ( $code >= 200 && $code < 300 ) {
			if ( ! is_array( $decoded ) ) {
				return new WP_Error( 'jv_bad_json', __( 'The API returned a response that could not be read.', 'juntavio-events' ) );
			}
			return array(
				'code'    => $code,
				'body'    => $decoded,
				'headers' => $headers,
			);
		}

		return $this->error_from_response( $code, $decoded, $headers );
	}

	/**
	 * Builds a WP_Error from a non-2xx response.
	 *
	 * @param int                      $code    HTTP status code.
	 * @param array<string,mixed>|null $decoded Decoded JSON body, if any.
	 * @param array<string,string>     $headers Response headers.
	 * @return WP_Error
	 */
	private function error_from_response( $code, $decoded, array $headers ) {
		$api_code = is_array( $decoded ) && isset( $decoded['error'] ) ? (string) $decoded['error'] : '';
		$message  = is_array( $decoded ) && isset( $decoded['message'] ) ? (string) $decoded['message'] : '';

		if ( '' === $message ) {
			$message = sprintf(
				/* translators: %d: HTTP status code. */
				__( 'The API responded with status %d.', 'juntavio-events' ),
				$code
			);
		}

		$data = array( 'status' => $code );
		if ( 429 === $code ) {
			$retry_after         = isset( $headers['retry-after'] ) ? (int) $headers['retry-after'] : 0;
			$data['retry_after'] = $retry_after;
		}

		return new WP_Error( '' !== $api_code ? 'jv_' . $api_code : 'jv_http_' . $code, $message, $data );
	}
}
