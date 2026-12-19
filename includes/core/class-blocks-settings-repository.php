<?php
/**
 * Settings repository.
 *
 * Single read-only accessor for plugin options. New feature classes
 * receive an instance of this via constructor injection. Centralizes
 * type coercion so individual features never call `(bool) (int) get_option`.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read-only options accessor with type coercion.
 *
 * @since 026.05.01
 */
final class Blocks_Settings_Repository {

	/**
	 * Read a boolean option.
	 *
	 * Coerces stored '0' / '1' / 0 / 1 / true / false into a clean bool.
	 *
	 * @since 026.05.01
	 *
	 * @param string $key             Option name.
	 * @param bool   $default_value   Default returned when option is absent.
	 * @return bool
	 */
	public function get_bool( string $key, bool $default_value = false ): bool {
		$raw = get_option( $key, $default_value ? 1 : 0 );
		return is_scalar( $raw ) && (int) $raw > 0;
	}

	/**
	 * Read an integer option.
	 *
	 * @since 026.05.01
	 *
	 * @param string $key             Option name.
	 * @param int    $default_value   Default returned when option is absent.
	 * @return int
	 */
	public function get_int( string $key, int $default_value = 0 ): int {
		$raw = get_option( $key, $default_value );
		return is_scalar( $raw ) ? (int) $raw : $default_value;
	}

	/**
	 * Read a string option.
	 *
	 * @since 026.05.01
	 *
	 * @param string $key             Option name.
	 * @param string $default_value   Default returned when option is absent.
	 * @return string
	 */
	public function get_string( string $key, string $default_value = '' ): string {
		$raw = get_option( $key, $default_value );
		return is_scalar( $raw ) ? (string) $raw : $default_value;
	}

	public function get_image_url( string $key, string $size = 'full' ): string {
		$attachment_id = $this->get_int( $key );
		if ( 0 >= $attachment_id ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $attachment_id, $size );

		return is_string( $url ) ? $url : '';
	}
}
