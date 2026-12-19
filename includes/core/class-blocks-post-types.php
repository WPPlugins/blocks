<?php
/**
 * Post type and taxonomy registration for Blocks plugin.
 *
 * @package Blocks
 * @since   026.02.22
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the wpcmsb_cms_block post type and related taxonomies.
 *
 * @since 026.02.22
 */
class Blocks_Post_Types {

	/** @return void */
	public static function register_hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * @param string|null $locale Optional locale override.
	 * @return bool Whether the MO file was loaded.
	 */
	public static function load_textdomain( $locale = null ) {
		if ( null === $locale ) {
			$locale = get_locale();
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Standard WordPress core filter for plugin localization.
		$locale = apply_filters( 'plugin_locale', $locale, 'blocks' );
		$mofile = 'blocks-' . ( is_scalar( $locale ) ? (string) $locale : '' ) . '.mo';

		$mofile_local  = BLOCKS_PLUGIN_DIR . '/languages/' . $mofile;
		$mofile_global = WP_LANG_DIR . '/blocks/' . $mofile;

		if ( file_exists( $mofile_global ) ) {
			return load_textdomain( 'blocks', $mofile_global );
		} elseif ( file_exists( $mofile_local ) ) {
			return load_textdomain( 'blocks', $mofile_local );
		}

		return false;
	}

	/** @return void */
	public static function register() {
		register_post_type(
			'wpcmsb_cms_block',
			array(
				'labels'          => array(
					'name'          => __( 'Blocks', 'blocks' ),
					'singular_name' => __( 'Block', 'blocks' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'capability_type' => 'page',
				'supports'        => array( 'title', 'editor', 'custom-fields' ),
				'taxonomies'      => array( 'blocks_category' ),
			)
		);

		register_taxonomy(
			'blocks_category',
			'wpcmsb_cms_block',
			array(
				'labels'            => array(
					'name'              => __( 'Block Categories', 'blocks' ),
					'singular_name'     => __( 'Block Category', 'blocks' ),
					'search_items'      => __( 'Search Categories', 'blocks' ),
					'all_items'         => __( 'All Categories', 'blocks' ),
					'parent_item'       => __( 'Parent Category', 'blocks' ),
					'parent_item_colon' => __( 'Parent Category:', 'blocks' ),
					'edit_item'         => __( 'Edit Category', 'blocks' ),
					'update_item'       => __( 'Update Category', 'blocks' ),
					'add_new_item'      => __( 'Add New Category', 'blocks' ),
					'new_item_name'     => __( 'New Category Name', 'blocks' ),
					'menu_name'         => __( 'Categories', 'blocks' ),
				),
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_admin_column' => false,
				'query_var'         => false,
				'rewrite'           => false,
			)
		);

		register_taxonomy(
			'blocks_tag',
			'wpcmsb_cms_block',
			array(
				'labels'            => array(
					'name'          => __( 'Block Tags', 'blocks' ),
					'singular_name' => __( 'Block Tag', 'blocks' ),
					'search_items'  => __( 'Search Tags', 'blocks' ),
					'all_items'     => __( 'All Tags', 'blocks' ),
					'edit_item'     => __( 'Edit Tag', 'blocks' ),
					'update_item'   => __( 'Update Tag', 'blocks' ),
					'add_new_item'  => __( 'Add New Tag', 'blocks' ),
					'new_item_name' => __( 'New Tag Name', 'blocks' ),
					'menu_name'     => __( 'Tags', 'blocks' ),
				),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_admin_column' => false,
				'query_var'         => false,
				'rewrite'           => false,
			)
		);
	}
}
