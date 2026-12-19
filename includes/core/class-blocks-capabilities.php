<?php
/**
 * Capability mapping for Blocks custom post type.
 *
 * @package Blocks
 * @since   026.02.22
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Maps Blocks meta capabilities to primitive WordPress capabilities.
 *
 * @since 026.02.22
 */
class Blocks_Capabilities {

	/** @return void */
	public static function register_hooks() {
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_meta_cap' ), 10, 4 );
	}

	/**
	 * @param array  $caps    Required primitive capabilities.
	 * @param string $cap     Capability being checked.
	 * @param int    $user_id User ID.
	 * @param array  $args    Additional arguments.
	 * @return array
	 */
	public static function map_meta_cap( $caps, $cap, $user_id, $args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP map_meta_cap filter signature requires all four parameters.
		$meta_caps = array(
			'blocks_edit_cms_block'   => BLOCKS_ADMIN_READ_WRITE_CAPABILITY,
			'blocks_edit_cms_blocks'  => BLOCKS_ADMIN_READ_WRITE_CAPABILITY,
			'blocks_read_cms_blocks'  => BLOCKS_ADMIN_READ_CAPABILITY,
			'blocks_delete_cms_block' => BLOCKS_ADMIN_READ_WRITE_CAPABILITY,
		);

		$filtered_caps = apply_filters( 'blocks_map_meta_cap', $meta_caps );
		$meta_caps     = is_array( $filtered_caps ) ? $filtered_caps : $meta_caps;

		$caps = array_diff( $caps, array_keys( $meta_caps ) );

		if ( isset( $meta_caps[ $cap ] ) ) {
			$caps[] = $meta_caps[ $cap ];
		}

		return $caps;
	}
}
