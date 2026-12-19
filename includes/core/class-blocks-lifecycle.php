<?php
/**
 * Normalizes add_option_{name} and update_option_{name} callbacks.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Static helpers for option lifecycle hooks.
 *
 * @since 026.05.01
 */
final class Blocks_Lifecycle {

	/**
	 * Static-only API. Prevent instantiation.
	 *
	 * @since 026.05.01
	 */
	private function __construct() {}

	/**
	 * Register a single callback for both add_option_{name} and
	 * update_option_{name}, normalizing the parameter order.
	 *
	 * Callback signature: function ( mixed $old_value, mixed $new_value ): void.
	 * On `add_option_*`, $old_value is null.
	 *
	 * @since 026.05.01
	 *
	 * @param string   $option_name Option name (no `add_option_` / `update_option_` prefix).
	 * @param callable $callback    User callback. Will be invoked with normalized args.
	 * @return void
	 */
	public static function register_for( string $option_name, callable $callback ): void {
		// A null old value identifies the first option save.
		add_action(
			'add_option_' . $option_name,
			static function ( $added_option_name, $value ) use ( $callback ): void {
				unset( $added_option_name );
				$callback( null, $value );
			},
			10,
			2
		);

		add_action(
			'update_option_' . $option_name,
			static function ( $old_value, $new_value, $updated_option_name ) use ( $callback ): void {
				unset( $updated_option_name );
				$callback( $old_value, $new_value );
			},
			10,
			3
		);
	}
}
