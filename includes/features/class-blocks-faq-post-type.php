<?php
/**
 * FAQ post type.
 *
 * Registers `post_type = 'faq'`. Opt-in via `blocks_faq_enabled`.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * FAQ custom post type registrar.
 *
 * @since 026.05.01
 */
final class Blocks_Faq_Post_Type {

	const POST_TYPE   = 'faq';
	const OPTION_NAME = 'blocks_faq_enabled';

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

		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the FAQ CPT.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => _x( 'FAQs', 'post type general name', 'blocks' ),
					'singular_name' => _x( 'FAQ', 'post type singular name', 'blocks' ),
					'add_new_item'  => __( 'Add New FAQ', 'blocks' ),
					'edit_item'     => __( 'Edit FAQ', 'blocks' ),
					'all_items'     => __( 'All FAQs', 'blocks' ),
					'menu_name'     => _x( 'FAQs', 'admin menu', 'blocks' ),
				),
				'description'         => __( 'Frequently Asked Questions (Blocks)', 'blocks' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => true,
				'show_in_rest'        => true,
				'rest_base'           => 'faqs',
				'menu_position'       => 5,
				'menu_icon'           => 'dashicons-editor-help',
				'capability_type'     => 'post',
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
			)
		);
	}

	/**
	 * Lifecycle handler — flag rewrite-rule flush on transitions.
	 *
	 * @since 026.05.01
	 *
	 * @param mixed $old_value Previous value (null on first add).
	 * @param mixed $new_value New value.
	 * @return void
	 */
	public function on_change( $old_value, $new_value ): void {
		if ( $old_value !== $new_value ) {
			set_transient( 'blocks_flush_rewrites', 1, MINUTE_IN_SECONDS * 5 );
		}
	}
}
