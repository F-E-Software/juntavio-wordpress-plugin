<?php
/**
 * Caching layer in front of the Juntavio API client.
 *
 * @package CreateBlock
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
	 * Returns an event listing, from cache when possible.
	 *
	 * @param array<string,mixed> $params Query parameters.
	 * @param int|null            $ttl    Override TTL in seconds; null uses the setting.
	 * @return array<string,mixed>|WP_Error Decoded body, or WP_Error when there is
	 *                                       neither a fresh nor a backup copy.
	 */
	public static function get_events( array $params = array(), $ttl = null ) {
		$params = self::normalize( $params );
		$ttl    = null === $ttl ? (int) JV_Events_Settings::get( 'cache_ttl' ) : (int) $ttl;
		$ttl    = max( 60, $ttl );

		$fresh_key  = self::key( $params, 'fresh' );
		$backup_key = self::key( $params, 'backup' );

		$fresh = get_transient( $fresh_key );
		if ( false !== $fresh ) {
			return $fresh;
		}

		$client = JV_Events_Settings::client();
		$result = $client->get_events( $params );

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
	 * Invalidates every cached response by bumping the version salt.
	 *
	 * @return void
	 */
	public static function flush() {
		JV_Events_Settings::bump_cache_version();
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
	 * Builds a transient key for a set of params and a copy kind.
	 *
	 * The base URL and version salt are folded in so switching environments or
	 * flushing never reuses a stale entry.
	 *
	 * @param array<string,mixed> $params Normalized params.
	 * @param string              $kind   'fresh' or 'backup'.
	 * @return string
	 */
	private static function key( array $params, $kind ) {
		$base    = (string) JV_Events_Settings::get( 'base_url' );
		$version = JV_Events_Settings::cache_version();
		$hash    = md5( $base . '|' . wp_json_encode( $params ) . '|v' . $version . '|' . $kind );
		return self::PREFIX . $hash;
	}
}
