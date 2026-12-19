<?php
/**
 * Resource Hints — preconnect emitter.
 *
 * Reads operator-configured origins (one per line, textarea on the Performance
 * tab) and appends them as <link rel="preconnect"> entries via the
 * wp_resource_hints filter. Site code can append origins via the
 * blocks_resource_hints_preconnect_origins filter without touching the
 * UI value.
 *
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preconnect resource-hint feature.
 */
class Blocks_Resource_Hints {

	/**
	 * Option name holding the operator-configured origins (textarea, one URL per line).
	 */
	const OPTION_NAME = 'blocks_perf_preconnect_origins';

	/**
	 * Settings repository for option reads.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param Blocks_Settings_Repository $repository Settings repository injected by the bootstrap.
	 */
	public function __construct( Blocks_Settings_Repository $repository ) {
		$this->repository = $repository;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'wp_resource_hints', array( $this, 'add_preconnect_origins' ), 10, 2 );
	}

	/**
	 * Append configured + filter-extended preconnect origins to WP's hint list.
	 *
	 * Hooked at default priority 10 so other plugins (WP Rocket, Jetpack) can
	 * interleave their own hints either before or after, depending on their
	 * own priority choice.
	 *
	 * @param array  $hints         Existing hints for this $relation_type.
	 * @param string $relation_type The relation type WordPress is collecting ('preconnect','dns-prefetch','prerender','prefetch').
	 * @return array Modified hints.
	 */
	public function add_preconnect_origins( $hints, $relation_type ) {
		if ( 'preconnect' !== $relation_type ) {
			return $hints;
		}

		$origins = $this->get_configured_origins();

		/**
		 * Filter the list of preconnect origins (configured + programmatic).
		 *
		 * Use this to append origins from a site-specific mu-plugin without
		 * editing the textarea. Receives the already-validated list — invalid
		 * URLs added via this filter are NOT re-validated, caller's responsibility.
		 *
		 * @param string[] $origins Array of origin URLs (https?://host, no trailing slash).
		 */
		$origins = (array) apply_filters( 'blocks_resource_hints_preconnect_origins', $origins );

		foreach ( $origins as $origin ) {
			if ( ! is_string( $origin ) || '' === trim( $origin ) ) {
				continue;
			}
			$hints[] = $origin;
		}

		return $hints;
	}

	/**
	 * Parse the operator's textarea value into a validated, deduped origin list.
	 *
	 * Validation rules:
	 *   - Must start with http:// or https:// (case-insensitive).
	 *   - Must pass esc_url_raw().
	 *   - Trailing slash stripped to dedup https://x.com/ vs https://x.com.
	 *   - Blank lines skipped silently.
	 *   - Invalid lines skipped silently (no admin notice — operator sees the
	 *     final hint list in the rendered HTML or DevTools).
	 *
	 * @return string[] Validated origin URLs.
	 */
	private function get_configured_origins() {
		$raw = $this->repository->get_string( self::OPTION_NAME, '' );
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$origins = array();
		$lines   = preg_split( '/[\r\n]+/', $raw );
		if ( ! is_array( $lines ) ) {
			$lines = array();
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( ! preg_match( '#^https?://#i', $line ) ) {
				continue;
			}
			$url = esc_url_raw( $line );
			if ( '' === $url ) {
				continue;
			}
			$url             = rtrim( $url, '/' );
			$origins[ $url ] = $url;
		}
		return array_values( $origins );
	}
}
