<?php
/**
 * Template loading with theme overrides.
 *
 * @package JuntavioEvents
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds and renders the plugin's PHP templates.
 *
 * A theme can override any template by copying it from the plugin's
 * `templates/` folder to `juntavio-events/` in the (child) theme, keeping the
 * same relative path, e.g. `yourtheme/juntavio-events/detail/facts.php`.
 */
class JV_Events_Templates {

	/**
	 * Resolves a template name to a file, theme first.
	 *
	 * @param string $name Template name without extension, e.g. "detail/facts".
	 * @return string Absolute path, or '' when not found.
	 */
	public static function locate( $name ) {
		$name = preg_replace( '#[^a-z0-9/_-]#', '', strtolower( (string) $name ) );
		$file = $name . '.php';

		$theme_file = locate_template( array( 'juntavio-events/' . $file ) );
		$path       = $theme_file ? $theme_file : JV_EVENTS_DIR . 'templates/' . $file;

		/**
		 * Filters the template file used for a Juntavio Events template.
		 *
		 * @param string $path Absolute path of the template.
		 * @param string $name Template name, e.g. "detail/facts".
		 */
		$path = (string) apply_filters( 'juntavio_events_template', $path, $name );

		return is_readable( $path ) ? $path : '';
	}

	/**
	 * Renders a template and returns its output.
	 *
	 * The template sees `$jv` (the view model) and `$jv_args` (the element's
	 * display arguments). Templates are responsible for escaping; values in
	 * the view model ending in `_html` are already safe HTML.
	 *
	 * @param string              $name    Template name, e.g. "detail/facts".
	 * @param array<string,mixed> $jv      View model.
	 * @param array<string,mixed> $jv_args Display arguments.
	 * @return string
	 */
	public static function render( $name, array $jv, array $jv_args = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $jv and $jv_args are read by the included template.
		$path = self::locate( $name );
		if ( '' === $path ) {
			return '';
		}

		ob_start();
		include $path;
		return (string) ob_get_clean();
	}
}
