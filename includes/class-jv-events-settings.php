<?php
/**
 * Settings screen and stored configuration for the Juntavio Events plugin.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Owns the plugin option, the Settings API screen, and the Flush / Test actions.
 *
 * Everything the client and cache need to read (base URL, key, TTL, defaults)
 * is exposed through the static accessors, so no other file touches the raw
 * option array.
 */
class JV_Events_Settings {

	const OPTION               = 'juntavio_events_settings';
	const CACHE_VERSION_OPTION = 'juntavio_events_cache_version';
	const MENU_SLUG            = 'juntavio-events';
	const GROUP                = 'juntavio_events_group';

	/**
	 * Singleton instance.
	 *
	 * @var JV_Events_Settings|null
	 */
	private static $instance = null;

	/**
	 * Returns the shared instance.
	 *
	 * @return JV_Events_Settings
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks the screen and action handlers into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_juntavio_events_flush', array( $this, 'handle_flush' ) );
		add_action( 'admin_post_juntavio_events_test', array( $this, 'handle_test' ) );
	}

	/**
	 * The built-in defaults, merged under any stored values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'base_url'          => 'https://juntavio.com/api/public/v1',
			'api_key'           => '',
			'cache_ttl'         => 720, // 12 minutes; the API itself caches ~10.
			'locale'            => 'en',
			'limit'             => 20,
			// Detail page map: no provider is preselected beyond plain links.
			'map_mode'          => 'links',
			'map_link'          => 'osm',
			'map_link_custom'   => '',
			'map_embed_custom'  => '',
			'map_provider_name' => '',
			'map_consent'       => true,
		);
	}

	/**
	 * Locales the Juntavio platform is documented in, as code => label.
	 *
	 * Used for the settings dropdown and to validate the stored value.
	 *
	 * @return array<string,string>
	 */
	public static function locales() {
		return array(
			'en' => __( 'English', 'juntavio-events' ),
			'de' => __( 'Deutsch', 'juntavio-events' ),
			'nl' => __( 'Nederlands', 'juntavio-events' ),
		);
	}

	/**
	 * The full settings array with defaults applied.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$all = wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );

		$override = self::base_url_override();
		if ( null !== $override ) {
			$all['base_url'] = $override;
		}

		return $all;
	}

	/**
	 * The base URL forced by the `JV_EVENTS_API_BASE_URL` constant, if defined.
	 *
	 * Lets a site (or the wp-env dev setup) pin the API endpoint in
	 * wp-config.php, e.g. to reach a Juntavio running on the Docker host.
	 *
	 * @return string|null
	 */
	public static function base_url_override() {
		if ( ! defined( 'JV_EVENTS_API_BASE_URL' ) || '' === (string) JV_EVENTS_API_BASE_URL ) {
			return null;
		}
		return untrailingslashit( esc_url_raw( (string) JV_EVENTS_API_BASE_URL ) );
	}

	/**
	 * Reads a single setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed Value, or null when unknown.
	 */
	public static function get( $key ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * The current cache-busting version, incremented on flush.
	 *
	 * @return int
	 */
	public static function cache_version() {
		return (int) get_option( self::CACHE_VERSION_OPTION, 1 );
	}

	/**
	 * Whether a usable API key and base URL are configured.
	 *
	 * @return bool
	 */
	public static function is_configured() {
		$all = self::all();
		return '' !== $all['api_key'] && '' !== $all['base_url'];
	}

	/**
	 * Registers the options page under Settings.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'Juntavio Events', 'juntavio-events' ),
			__( 'Juntavio Events', 'juntavio-events' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Registers the single stored option and its sanitizer.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitizes submitted settings.
	 *
	 * The API key is write-only from the UI's point of view: an empty submission
	 * keeps the stored key rather than wiping it, so the secret never has to be
	 * echoed back into the form to survive a save.
	 *
	 * @param array<string,mixed> $input Raw submitted values.
	 * @return array<string,mixed> Clean values to store.
	 */
	public function sanitize( $input ) {
		$input   = is_array( $input ) ? $input : array();
		$current = self::all();
		$clean   = array();

		if ( null !== self::base_url_override() ) {
			// The field is read-only while the constant is set; keep what is stored.
			$stored            = get_option( self::OPTION, array() );
			$clean['base_url'] = isset( $stored['base_url'] ) ? $stored['base_url'] : self::defaults()['base_url'];
		} else {
			$base_url          = isset( $input['base_url'] ) ? esc_url_raw( trim( $input['base_url'] ) ) : '';
			$clean['base_url'] = '' !== $base_url ? untrailingslashit( $base_url ) : self::defaults()['base_url'];
		}

		$submitted_key = isset( $input['api_key'] ) ? trim( $input['api_key'] ) : '';
		if ( '' === $submitted_key ) {
			$clean['api_key'] = $current['api_key'];
		} elseif ( self::is_valid_key( $submitted_key ) ) {
			$clean['api_key'] = $submitted_key;
		} else {
			$clean['api_key'] = $current['api_key'];
			add_settings_error(
				self::OPTION,
				'invalid_api_key',
				__( 'That API key does not look like a Juntavio key (jvk_…). It was not saved.', 'juntavio-events' )
			);
		}

		$ttl                = isset( $input['cache_ttl'] ) ? absint( $input['cache_ttl'] ) : 720;
		$clean['cache_ttl'] = max( 60, $ttl );

		$locale          = isset( $input['locale'] ) ? sanitize_text_field( $input['locale'] ) : 'en';
		$clean['locale'] = array_key_exists( $locale, self::locales() ) ? $locale : 'en';

		$limit          = isset( $input['limit'] ) ? absint( $input['limit'] ) : 20;
		$clean['limit'] = min( 100, max( 1, $limit ) );

		$mode              = isset( $input['map_mode'] ) ? sanitize_key( $input['map_mode'] ) : 'links';
		$clean['map_mode'] = array_key_exists( $mode, JV_Events_Map::modes() ) ? $mode : 'links';

		$link              = isset( $input['map_link'] ) ? sanitize_key( $input['map_link'] ) : 'osm';
		$clean['map_link'] = array_key_exists( $link, JV_Events_Map::link_providers() ) ? $link : 'osm';

		// Keep {placeholders} intact: esc_url_raw() would encode the braces.
		$link_custom              = isset( $input['map_link_custom'] ) ? trim( sanitize_text_field( $input['map_link_custom'] ) ) : '';
		$clean['map_link_custom'] = preg_match( '#^https?://#i', $link_custom ) ? $link_custom : '';

		$embed = isset( $input['map_embed_custom'] ) ? trim( (string) $input['map_embed_custom'] ) : '';
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			// Without unfiltered_html, allow an iframe embed but no scripts.
			$embed = wp_kses(
				$embed,
				array(
					'iframe' => array(
						'src'             => true,
						'title'           => true,
						'width'           => true,
						'height'          => true,
						'style'           => true,
						'class'           => true,
						'loading'         => true,
						'allow'           => true,
						'allowfullscreen' => true,
						'referrerpolicy'  => true,
					),
					'div'    => array(
						'class' => true,
						'id'    => true,
						'style' => true,
					),
				)
			);
		}
		$clean['map_embed_custom'] = $embed;

		$clean['map_provider_name'] = isset( $input['map_provider_name'] ) ? sanitize_text_field( $input['map_provider_name'] ) : '';
		$clean['map_consent']       = ! empty( $input['map_consent'] );

		// Any settings change should not serve pre-change payloads.
		self::bump_cache_version();

		return $clean;
	}

	/**
	 * Validates the shape of a Juntavio API key (`jvk_<12>_<43>`).
	 *
	 * @param string $key Candidate key.
	 * @return bool
	 */
	public static function is_valid_key( $key ) {
		return 1 === preg_match( '/^jvk_[A-Za-z0-9_-]{12}_[A-Za-z0-9_-]{43}$/', $key );
	}

	/**
	 * Increments the cache version, invalidating every cached response.
	 *
	 * @return void
	 */
	public static function bump_cache_version() {
		update_option( self::CACHE_VERSION_OPTION, self::cache_version() + 1 );
	}

	/**
	 * Handles the "Flush cache" button.
	 *
	 * @return void
	 */
	public function handle_flush() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'juntavio-events' ) );
		}
		check_admin_referer( 'juntavio_events_flush' );

		JV_Events_Cache::flush();

		$this->redirect_back( 'flushed' );
	}

	/**
	 * Handles the "Test connection" button by making a single-event request.
	 *
	 * @return void
	 */
	public function handle_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'juntavio-events' ) );
		}
		check_admin_referer( 'juntavio_events_test' );

		$client = self::client();
		$result = $client->test_connection();

		if ( is_wp_error( $result ) ) {
			set_transient(
				'juntavio_events_notice',
				array(
					'type' => 'error',
					'text' => $result->get_error_message(),
				),
				60
			);
			$this->redirect_back( 'tested' );
		}

		$total = isset( $result['total'] ) ? (int) $result['total'] : 0;
		$rate  = isset( $result['rate_remaining'] ) ? (int) $result['rate_remaining'] : null;
		$text  = sprintf(
			/* translators: %d: number of events reported by the API. */
			__( 'Connection OK. The API reports %d event(s) for this key.', 'juntavio-events' ),
			$total
		);
		if ( null !== $rate ) {
			$text .= ' ' . sprintf(
				/* translators: %d: remaining requests in the current rate-limit window. */
				__( 'Requests remaining this hour: %d.', 'juntavio-events' ),
				$rate
			);
		}

		set_transient(
			'juntavio_events_notice',
			array(
				'type' => 'success',
				'text' => $text,
			),
			60
		);
		$this->redirect_back( 'tested' );
	}

	/**
	 * Builds an API client from the stored settings.
	 *
	 * @return JV_Events_Client
	 */
	public static function client() {
		$all = self::all();
		return new JV_Events_Client( $all['base_url'], $all['api_key'] );
	}

	/**
	 * Redirects back to the settings screen after a POST action.
	 *
	 * @param string $status Status slug for the query string.
	 * @return void
	 */
	private function redirect_back( $status ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'      => self::MENU_SLUG,
					'jv_status' => $status,
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$all       = self::all();
		$has_key   = '' !== $all['api_key'];
		$key_hint  = $has_key ? substr( $all['api_key'], 0, 16 ) . '…' : '';
		$flush_url = wp_nonce_url( admin_url( 'admin-post.php?action=juntavio_events_flush' ), 'juntavio_events_flush' );
		$test_url  = wp_nonce_url( admin_url( 'admin-post.php?action=juntavio_events_test' ), 'juntavio_events_test' );

		$this->render_action_notice();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Juntavio Events', 'juntavio-events' ); ?></h1>

			<form action="options.php" method="post">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="jv_base_url"><?php esc_html_e( 'API base URL', 'juntavio-events' ); ?></label>
						</th>
						<td>
							<?php if ( null !== self::base_url_override() ) : ?>
								<input id="jv_base_url" type="url" class="regular-text" readonly
									value="<?php echo esc_attr( $all['base_url'] ); ?>" />
								<p class="description">
									<?php
									printf(
										/* translators: %s: name of the PHP constant. */
										esc_html__( 'Set by the %s constant in wp-config.php.', 'juntavio-events' ),
										'<code>JV_EVENTS_API_BASE_URL</code>'
									);
									?>
								</p>
							<?php else : ?>
								<input name="<?php echo esc_attr( self::OPTION ); ?>[base_url]" id="jv_base_url"
									type="url" class="regular-text" value="<?php echo esc_attr( $all['base_url'] ); ?>" />
								<p class="description">
									<?php
									printf(
										/* translators: %s: default API base URL. */
										esc_html__( 'Default: %s', 'juntavio-events' ),
										'<code>' . esc_html( self::defaults()['base_url'] ) . '</code>'
									);
									?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="jv_api_key"><?php esc_html_e( 'API key', 'juntavio-events' ); ?></label>
						</th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[api_key]" id="jv_api_key"
								type="password" class="regular-text" autocomplete="off" value=""
								placeholder="<?php echo $has_key ? esc_attr( $key_hint ) : 'jvk_…'; ?>" />
							<p class="description">
								<?php
								if ( $has_key ) {
									esc_html_e( 'A key is saved. Leave blank to keep it, or paste a new one to replace it.', 'juntavio-events' );
								} else {
									esc_html_e( 'Paste your Juntavio API key (jvk_…). Stored server-side; never sent to the browser.', 'juntavio-events' );
								}
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="jv_cache_ttl"><?php esc_html_e( 'Cache duration (seconds)', 'juntavio-events' ); ?></label>
						</th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[cache_ttl]" id="jv_cache_ttl"
								type="number" min="60" step="1" class="small-text" value="<?php echo esc_attr( $all['cache_ttl'] ); ?>" />
							<p class="description">
								<?php esc_html_e( 'How long to reuse a fetched response. Default 720 (12 minutes). Minimum 60.', 'juntavio-events' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="jv_locale"><?php esc_html_e( 'Default locale', 'juntavio-events' ); ?></label>
						</th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[locale]" id="jv_locale">
								<?php foreach ( self::locales() as $code => $label ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $all['locale'], $code ); ?>>
										<?php echo esc_html( $label . ' (' . $code . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description">
								<?php esc_html_e( 'Language used to resolve event and category translations.', 'juntavio-events' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="jv_limit"><?php esc_html_e( 'Default number of events', 'juntavio-events' ); ?></label>
						</th>
						<td>
							<input name="<?php echo esc_attr( self::OPTION ); ?>[limit]" id="jv_limit"
								type="number" min="1" max="100" step="1" class="small-text" value="<?php echo esc_attr( $all['limit'] ); ?>" />
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Event detail page', 'juntavio-events' ); ?></h2>
				<p><?php esc_html_e( 'Choose how the location of an event is shown. Embedding a map loads it from a third-party provider, which usually needs consent from your visitors.', 'juntavio-events' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="jv_map_mode"><?php esc_html_e( 'Map', 'juntavio-events' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[map_mode]" id="jv_map_mode">
								<?php foreach ( JV_Events_Map::modes() as $jv_value => $jv_label ) : ?>
									<option value="<?php echo esc_attr( $jv_value ); ?>" <?php selected( $all['map_mode'], $jv_value ); ?>><?php echo esc_html( $jv_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Consent', 'juntavio-events' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[map_consent]" value="1" <?php checked( ! empty( $all['map_consent'] ) ); ?> />
								<?php esc_html_e( 'Load embedded maps only after the visitor clicks "Show map"', 'juntavio-events' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Turn off only if a consent plugin already blocks the map until visitors agree.', 'juntavio-events' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="jv_map_embed_custom"><?php esc_html_e( 'Custom embed', 'juntavio-events' ); ?></label></th>
						<td>
							<textarea name="<?php echo esc_attr( self::OPTION ); ?>[map_embed_custom]" id="jv_map_embed_custom" rows="4" class="large-text code"><?php echo esc_textarea( $all['map_embed_custom'] ); ?></textarea>
							<p class="description">
								<?php esc_html_e( 'Used with "Custom embed". HTML for the map, with the placeholders {lat}, {lng}, {name}, {address}, {query} (venue and address) and {query_url} (URL-encoded).', 'juntavio-events' ); ?>
							</p>
							<p>
								<label for="jv_map_provider_name"><?php esc_html_e( 'Provider name shown to visitors', 'juntavio-events' ); ?></label><br />
								<input type="text" name="<?php echo esc_attr( self::OPTION ); ?>[map_provider_name]" id="jv_map_provider_name" class="regular-text" value="<?php echo esc_attr( $all['map_provider_name'] ); ?>" />
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="jv_map_link"><?php esc_html_e( '"Open in maps" link', 'juntavio-events' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( self::OPTION ); ?>[map_link]" id="jv_map_link">
								<?php foreach ( JV_Events_Map::link_providers() as $jv_value => $jv_label ) : ?>
									<option value="<?php echo esc_attr( $jv_value ); ?>" <?php selected( $all['map_link'], $jv_value ); ?>><?php echo esc_html( $jv_label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p>
								<label for="jv_map_link_custom"><?php esc_html_e( 'Custom link URL', 'juntavio-events' ); ?></label><br />
								<input type="text" name="<?php echo esc_attr( self::OPTION ); ?>[map_link_custom]" id="jv_map_link_custom" class="large-text code" placeholder="https://maps.example.org/?lat={lat}&amp;lon={lng}" value="<?php echo esc_attr( $all['map_link_custom'] ); ?>" />
							</p>
							<p class="description"><?php esc_html_e( 'Placeholders: {lat}, {lng}, {name}, {address}, {query}. Values are URL-encoded.', 'juntavio-events' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr />
			<h2><?php esc_html_e( 'Maintenance', 'juntavio-events' ); ?></h2>
			<p>
				<a href="<?php echo esc_url( $test_url ); ?>" class="button">
					<?php esc_html_e( 'Test connection', 'juntavio-events' ); ?>
				</a>
				<a href="<?php echo esc_url( $flush_url ); ?>" class="button">
					<?php esc_html_e( 'Flush cache', 'juntavio-events' ); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Prints the one-shot notice stored by a Flush / Test action.
	 *
	 * @return void
	 */
	private function render_action_notice() {
		$notice = get_transient( 'juntavio_events_notice' );
		if ( $notice ) {
			delete_transient( 'juntavio_events_notice' );
			$class = 'success' === $notice['type'] ? 'notice-success' : 'notice-error';
			printf(
				'<div class="notice %1$s is-dismissible"><p>%2$s</p></div>',
				esc_attr( $class ),
				esc_html( $notice['text'] )
			);
			return;
		}

		$status = isset( $_GET['jv_status'] ) ? sanitize_key( wp_unslash( $_GET['jv_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'flushed' === $status ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'Cache flushed.', 'juntavio-events' )
			);
		}
	}
}
