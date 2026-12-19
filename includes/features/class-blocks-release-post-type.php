<?php
/**
 * Release post type and changelog_plugin taxonomy.
 *
 * Not publicly queryable — entries render only via [changelog] shortcode.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Release CPT registrar.
 *
 * @since 026.05.01
 */
final class Blocks_Release_Post_Type {

	const POST_TYPE   = 'release';
	const TAXONOMY    = 'changelog_plugin';
	const OPTION_NAME = 'blocks_release_enabled';

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Register hooks.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		Blocks_Lifecycle::register_for( self::OPTION_NAME, array( $this, 'on_change' ) );

		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_taxonomy' ), 0 );
		add_action( 'init', array( $this, 'register_post_type' ) );
	}

	/**
	 * Register the post type.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => _x( 'Releases', 'post type general name', 'blocks' ),
					'singular_name' => _x( 'Release', 'post type singular name', 'blocks' ),
					'add_new_item'  => __( 'Add New Release', 'blocks' ),
					'edit_item'     => __( 'Edit Release', 'blocks' ),
					'all_items'     => __( 'All Releases', 'blocks' ),
					'menu_name'     => _x( 'Releases', 'admin menu', 'blocks' ),
				),
				'description'         => __( 'Plugin release changelog entries (Blocks)', 'blocks' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'releases',
				'menu_position'       => 7,
				'menu_icon'           => 'dashicons-backup',
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title' ),
				'taxonomies'          => array( self::TAXONOMY ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
			)
		);
	}

	/**
	 * Register the taxonomy.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_taxonomy(): void {
		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => _x( 'Plugins', 'taxonomy general name', 'blocks' ),
					'singular_name' => _x( 'Plugin', 'taxonomy singular name', 'blocks' ),
					'all_items'     => __( 'All Plugins', 'blocks' ),
					'edit_item'     => __( 'Edit Plugin', 'blocks' ),
					'menu_name'     => __( 'Plugins', 'blocks' ),
				),
				'description'        => __( 'Plugin identifier for changelog filtering', 'blocks' ),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => false,
				'show_in_rest'       => true,
				'rest_base'          => 'changelog-plugins',
				'hierarchical'       => true,
				'rewrite'            => false,
				'query_var'          => false,
				'show_admin_column'  => true,
			)
		);
	}

	/**
	 * Lifecycle handler.
	 *
	 * @since 026.05.01
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 * @return void
	 */
	public function on_change( $old_value, $new_value ): void {
		if ( $old_value !== $new_value ) {
			set_transient( 'blocks_flush_rewrites', 1, MINUTE_IN_SECONDS * 5 );
		}
	}
}
