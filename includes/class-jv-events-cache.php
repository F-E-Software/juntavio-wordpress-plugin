<?php
/**
 * Caching layer in front of the Juntavio API client.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wraps {@see JV_Events_Client} with WordPress transients.
 *
 * Two copies are kept per query: a short-lived "fresh" copy governed by the
 * configured TTL, and a long-lived "backup" used only when a live fetch fails,
 * so a rate-limit spike or a brief API outage degrades to slightly stale data
 * instead of an error. Invalidation is done by a version salt baked into every
 * key, so a single option bump orphans every entry at once.
 */
class JV_Events_Cache {

	const PREFIX     = 'jv_ev_';
	const BACKUP_TTL = DAY_IN_SECONDS;

	/**
	 * Categories are static code data on the API side, so they can be held far
	 * longer than the per-request event TTL.
	 */
	const CATEGORIES_TTL = 6 * HOUR_IN_SECONDS;

	/**
	 * Returns an event listing, from cache when possible.
	 *
	 * @param array<string,mixed> $params Query parameters.
	 * @param int|null            $ttl    Override TTL in seconds; null uses the setting.
	 * @return array<string,mixed>|WP_Error Decoded body, or WP_Error when there is
	 *                                       neither a fresh nor a backup copy.
	 */
	public static function get_events( array $params = array(), $ttl = null ) {
		$ttl = null === $ttl ? (int) JV_Events_Settings::get( 'cache_ttl' ) : (int) $ttl;

		return self::remember(
			'events',
			$params,
			$ttl,
			static function ( $client, $p ) {
				return $client->get_events( $p );
			}
		);
	}

	/**
	 * Returns the category reference list, from cache when possible.
	 *
	 * @param string $locale Locale for category titles.
	 * @return array<string,mixed>|WP_Error Decoded body, or WP_Error.
	 */
	public static function get_categories( $locale = 'en' ) {
		return self::remember(
			'categories',
			array( 'locale' => $locale ),
			self::CATEGORIES_TTL,
			static function ( $client, $p ) {
				return $client->get_categories( isset( $p['locale'] ) ? $p['locale'] : 'en' );
			}
		);
	}

	/**
	 * Returns a single event by id, from cache when possible.
	 *
	 * @param string   $id     Event id.
	 * @param string   $locale Locale for translations.
	 * @param int|null $ttl    Override TTL in seconds; null uses the setting.
	 * @return array<string,mixed>|WP_Error Decoded body, or WP_Error.
	 */
	public static function get_event( $id, $locale = 'en', $ttl = null ) {
		return self::remember(
			'event',
			array(
				'id'     => (string) $id,
				'locale' => $locale,
			),
			null === $ttl ? (int) JV_Events_Settings::get( 'cache_ttl' ) : (int) $ttl,
			static function ( $client, $p ) {
				return $client->get_event( $p['id'], isset( $p['locale'] ) ? $p['locale'] : 'en' );
			}
		);
	}

	/**
	 * Returns the city the API key is bound to, from cache when possible.
	 *
	 * @return array<string,mixed>|WP_Error Decoded body, or WP_Error.
	 */
	public static function get_city() {
		return self::remember(
			'city',
			array(),
			self::CATEGORIES_TTL,
			static function ( $client ) {
				return $client->get_city();
			}
		);
	}

	/**
	 * Invalidates every cached response by bumping the version salt.
	 *
	 * @return void
	 */
	public static function flush() {
		JV_Events_Settings::bump_cache_version();
	}

	/**
	 * Fetch-through cache with a stale-on-error backup.
	 *
	 * @param string              $bucket  Namespace for the entry (e.g. "events").
	 * @param array<string,mixed> $params  Query parameters.
	 * @param int                 $ttl     Fresh-copy TTL in seconds.
	 * @param callable            $fetcher Receives ( JV_Events_Client, array $params ).
	 * @return array<string,mixed>|WP_Error
	 */
	private static function remember( $bucket, array $params, $ttl, callable $fetcher ) {
		$params = self::normalize( $params );
		$ttl    = max( 60, (int) $ttl );

		// The fresh copy is keyed by its TTL too, so a block with a short cache
		// duration never reuses an entry written by one with a longer duration.
		// The backup copy is shared: any recent data beats an error.
		$fresh_key  = self::key( $bucket, $params, 'fresh-' . $ttl );
		$backup_key = self::key( $bucket, $params, 'backup' );

		$fresh = get_transient( $fresh_key );
		if ( false !== $fresh ) {
			return $fresh;
		}

		$client = JV_Events_Settings::client();
		$result = $fetcher( $client, $params );

		if ( is_wp_error( $result ) ) {
			$backup = get_transient( $backup_key );
			if ( false !== $backup ) {
				return $backup;
			}
			return $result;
		}

		set_transient( $fresh_key, $result, $ttl );
		set_transient( $backup_key, $result, self::BACKUP_TTL );

		return $result;
	}

	/**
	 * Normalizes params so equivalent queries share a cache entry.
	 *
	 * Empty values are dropped and keys are sorted, so `?a=&limit=10` and
	 * `?limit=10` resolve to the same key.
	 *
	 * @param array<string,mixed> $params Raw params.
	 * @return array<string,mixed> Normalized params.
	 */
	private static function normalize( array $params ) {
		$out = array();
		foreach ( $params as $key => $value ) {
			if ( null === $value || '' === $value || array() === $value ) {
				continue;
			}
			$out[ (string) $key ] = is_array( $value ) ? $value : (string) $value;
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Builds a transient key for a bucket, its params and a copy kind.
	 *
	 * The base URL and version salt are folded in so switching environments or
	 * flushing never reuses a stale entry.
	 *
	 * @param string              $bucket Entry namespace.
	 * @param array<string,mixed> $params Normalized params.
	 * @param string              $kind   'fresh' or 'backup'.
	 * @return string
	 */
	private static function key( $bucket, array $params, $kind ) {
		$base    = (string) JV_Events_Settings::get( 'base_url' );
		$version = JV_Events_Settings::cache_version();
		$hash    = md5( $bucket . '|' . $base . '|' . wp_json_encode( $params ) . '|v' . $version . '|' . $kind );
		return self::PREFIX . $hash;
	}
}
