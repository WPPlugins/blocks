<?php
/**
 * Idle redirect for inactive visitors
 *
 * Redirects visitors to homepage after a period of inactivity on specific pages.
 * Configurable via the 'blocks_idle_redirect_config' filter.
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Idle redirect handler
 */
final class Blocks_Idle_Redirect {

	const OPTION_NAME = 'blocks_idle_redirect_enabled';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_script' ) );
	}


	public function enqueue_script(): void {
		if ( ! $this->should_redirect() ) {
			return;
		}

		$config = $this->get_config();

		wp_register_script( 'blocks-idle-redirect', '', array(), BLOCKS_VERSION, true );
		wp_enqueue_script( 'blocks-idle-redirect' );
		wp_add_inline_script( 'blocks-idle-redirect', $this->get_script( $config ) );
	}

	/** @return array Configuration array. */
	private function get_config(): array {
		$timeout_seconds = $this->settings->get_int( 'blocks_idle_redirect_timeout', 360 );
		$timeout_ms      = $timeout_seconds * 1000;

		$defaults = array(
			'timeout'            => $timeout_ms,
			'redirect_url'       => home_url( '/' ),
			'pages'              => array(),
			'include_singles'    => true,
			'include_archives'   => true,
			'include_taxonomies' => true,
		);

		$config = apply_filters( 'blocks_idle_redirect_config', $defaults );

		return is_array( $config ) ? $config : $defaults;
	}


	private function should_redirect(): bool {
		$config = $this->get_config();

		if ( ! empty( $config['pages'] ) && is_page( $config['pages'] ) ) {
			return true;
		}

		if ( $config['include_singles'] && is_single() ) {
			return true;
		}

		if ( $config['include_archives'] && is_archive() ) {
			return true;
		}

		if ( $config['include_taxonomies'] && ( is_tag() || is_author() || is_category() ) ) {
			return true;
		}

		return false;
	}

	/**
	 * @param array $config Configuration array.
	 * @return string
	 */
	private function get_script( array $config ): string {
		$timeout = (int) $config['timeout'];
		$url     = esc_url( $config['redirect_url'] );

		return '(function(){\'use strict\';setTimeout(function(){window.location.href=\'' . $url . '\';},' . $timeout . ');})();';
	}
}
