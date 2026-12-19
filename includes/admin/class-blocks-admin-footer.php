<?php
/**
 * Admin footer text.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Custom admin footer text.
 *
 * @since 026.05.01
 */
final class Blocks_Admin_Footer {

	const OPTION_NAME = 'blocks_admin_footer_enabled';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_filter( 'admin_footer_text', array( $this, 'filter_footer' ) );
	}

	/**
	 * @since 026.05.01
	 * @return string
	 */
	public function filter_footer(): string {
		$site_name     = get_bloginfo( 'name' );
		$site_url      = home_url();
		$developer     = self::to_string( apply_filters( 'blocks_admin_footer_developer', 'renzo.io' ) );
		$developer_url = self::to_string( apply_filters( 'blocks_admin_footer_developer_url', 'https://renzojohnson.com' ) );

		return sprintf(
			/* translators: 1: site URL, 2: site name, 3: developer URL, 4: developer name */
			__( 'Developed for <a href="%1$s">%2$s</a>. Made Awesome by <a href="%3$s" target="_blank">%4$s</a>.', 'blocks' ),
			esc_url( $site_url ),
			esc_html( $site_name ),
			esc_url( $developer_url ),
			esc_html( $developer )
		);
	}

	/**
	 * @param mixed $value
	 * @return string
	 */
	private static function to_string( $value ): string {
		if ( is_scalar( $value ) || ( is_object( $value ) && method_exists( $value, '__toString' ) ) ) {
			return (string) $value;
		}
		return '';
	}
}
