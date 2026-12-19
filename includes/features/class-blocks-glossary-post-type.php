<?php
/**
 * Glossary + Glossary Term post types.
 *
 * Public/queryable; rewrite rules require a flush on toggle transitions.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Glossary + Glossary Term registrar.
 *
 * @since 026.05.01
 */
final class Blocks_Glossary_Post_Type {

	const POST_TYPE_GLOSSARY = 'glossary';
	const POST_TYPE_TERM     = 'glossary-term';
	const OPTION_NAME        = 'blocks_glossary_enabled';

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
		add_action( 'init', array( $this, 'register_glossary' ) );
		add_action( 'init', array( $this, 'register_glossary_term' ) );
	}

	/**
	 * Register the glossary post type.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_glossary(): void {
		register_post_type(
			self::POST_TYPE_GLOSSARY,
			array(
				'labels'              => array(
					'name'          => _x( 'Glossary', 'post type general name', 'blocks' ),
					'singular_name' => _x( 'Glossary Entry', 'post type singular name', 'blocks' ),
					'add_new_item'  => __( 'Add New Glossary Entry', 'blocks' ),
					'edit_item'     => __( 'Edit Glossary Entry', 'blocks' ),
					'all_items'     => __( 'All Glossary Entries', 'blocks' ),
					'menu_name'     => _x( 'Glossary', 'admin menu', 'blocks' ),
				),
				'description'         => __( 'Glossary entries (Blocks)', 'blocks' ),
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => true,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'glossary',
				'menu_position'       => 8,
				'menu_icon'           => 'dashicons-book-alt',
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'custom-fields' ),
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'glossary',
					'with_front' => false,
				),
				'query_var'           => true,
				'can_export'          => true,
			)
		);
	}

	/**
	 * Register the glossary-term post type.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_glossary_term(): void {
		register_post_type(
			self::POST_TYPE_TERM,
			array(
				'labels'              => array(
					'name'          => _x( 'Glossary Terms', 'post type general name', 'blocks' ),
					'singular_name' => _x( 'Glossary Term', 'post type singular name', 'blocks' ),
					'add_new_item'  => __( 'Add New Term', 'blocks' ),
					'edit_item'     => __( 'Edit Term', 'blocks' ),
					'all_items'     => __( 'All Terms', 'blocks' ),
					'menu_name'     => _x( 'Terms', 'admin menu', 'blocks' ),
				),
				'description'         => __( 'Detailed term definitions (Blocks)', 'blocks' ),
				'public'              => true,
				'publicly_queryable'  => true,
				'exclude_from_search' => false,
				'show_ui'             => true,
				// Nest under the Glossary top-level menu (no separate top-level entry).
				'show_in_menu'        => 'edit.php?post_type=' . self::POST_TYPE_GLOSSARY,
				'show_in_nav_menus'   => true,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'glossary-terms',
				'menu_icon'           => 'dashicons-editor-spellcheck',
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'custom-fields' ),
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => 'glossary-term',
					'with_front' => false,
				),
				'query_var'           => true,
				'can_export'          => true,
			)
		);
	}

	/**
	 * Lifecycle handler — flag rewrite-rule flush on transitions.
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
