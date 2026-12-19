<?php
/**
 * Page builder integrations for Blocks plugin.
 *
 * Conditionally registers Blocks elements for 10 page builders:
 * Gutenberg, Elementor, Divi, Bricks, Beaver, WPBakery, Oxygen,
 * Zion, Thrive, Breakdance, and Fusion (Avada).
 *
 * @package Blocks
 * @since   026.02.22
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page builder integration manager.
 *
 * @since 026.02.22
 */
class Blocks_Page_Builders {

	/**
	 * Register all page builder hooks (conditional on builder availability).
	 *
	 * @return void
	 */
	public static function register_hooks() {
		// Gutenberg (always loaded — core block editor).
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/gutenberg-block.php';

		// Elementor.
		if ( did_action( 'elementor/loaded' ) ) {
			add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor_widget' ) );
		}

		// Divi.
		if ( function_exists( 'et_setup_theme' ) ) {
			add_action( 'et_builder_ready', array( __CLASS__, 'register_divi_module' ) );
		}

		// Bricks.
		if ( defined( 'BRICKS_VERSION' ) ) {
			add_action( 'init', array( __CLASS__, 'register_bricks_element' ), 11 );
		}

		// Beaver Builder.
		if ( class_exists( 'FLBuilder' ) ) {
			add_action( 'init', array( __CLASS__, 'register_beaver_module' ) );
		}

		// WPBakery.
		if ( defined( 'WPB_VC_VERSION' ) ) {
			add_action( 'vc_before_init', array( __CLASS__, 'register_wpbakery_element' ) );
		}

		// Oxygen.
		if ( defined( 'CT_VERSION' ) ) {
			add_action( 'init', array( __CLASS__, 'register_oxygen_element' ) );
		}

		// Zion Builder.
		if ( defined( 'ZNB_VERSION' ) ) {
			add_action( 'zionbuilder/elements/register', array( __CLASS__, 'register_zion_element' ) );
		}

		// Thrive Architect.
		if ( defined( 'TVE_VERSION' ) ) {
			add_filter( 'tcb_elements_config', array( __CLASS__, 'register_thrive_element' ) );
		}

		// Breakdance.
		if ( defined( 'BREAKDANCE_VERSION' ) ) {
			add_action( 'breakdance_register_elements', array( __CLASS__, 'register_breakdance_element' ) );
		}

		// Fusion Builder (Avada).
		if ( class_exists( 'FusionBuilder' ) ) {
			add_action( 'fusion_builder_before_init', array( __CLASS__, 'register_fusion_element' ) );
		}

		// Clear dropdown cache when blocks change.
		add_action( 'blocks_after_save', array( __CLASS__, 'clear_dropdown_cache' ) );
		add_action( 'blocks_after_delete', array( __CLASS__, 'clear_dropdown_cache' ) );
	}

	/**
	 * Register Elementor widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 * @return void
	 */
	public static function register_elementor_widget( $widgets_manager ) {
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/elementor-widget.php';
		$widgets_manager->register( new \Blocks_Elementor_Widget() );
	}

	/**
	 * Register Divi module.
	 *
	 * @return void
	 */
	public static function register_divi_module() {
		if ( ! class_exists( 'ET_Builder_Module' ) ) {
			return;
		}
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/divi-module.php';
	}

	/**
	 * Register Bricks element.
	 *
	 * @return void
	 */
	public static function register_bricks_element() {
		if ( ! function_exists( 'bricks_register_element' ) ) {
			return;
		}
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/bricks-element.php';
		bricks_register_element( 'page-builders/bricks-element.php' );
	}

	/**
	 * Register Beaver Builder module.
	 *
	 * @return void
	 */
	public static function register_beaver_module() {
		if ( ! class_exists( 'FLBuilder' ) ) {
			return;
		}
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/beaver-module.php';
	}

	/**
	 * Register WPBakery element.
	 *
	 * @return void
	 */
	public static function register_wpbakery_element() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		$blocks = self::get_all_blocks_for_dropdown();

		vc_map(
			array(
				'name'        => __( 'Block', 'blocks' ),
				'base'        => 'block',
				'description' => __( 'Insert a custom block', 'blocks' ),
				'category'    => __( 'Content', 'blocks' ),
				'icon'        => 'icon-wpb-blocks',
				'params'      => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Select Block', 'blocks' ),
						'param_name'  => 'id',
						'value'       => $blocks,
						'description' => __( 'Choose which block to display', 'blocks' ),
						'admin_label' => true,
					),
				),
			)
		);
	}

	/**
	 * Register Oxygen element.
	 *
	 * @return void
	 */
	public static function register_oxygen_element() {
		if ( ! class_exists( 'OxyEl' ) ) {
			return;
		}
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/oxygen-element.php';
	}

	/**
	 * Register Zion Builder element.
	 *
	 * @param object $elements_manager Zion elements manager.
	 * @return void
	 */
	public static function register_zion_element( $elements_manager ) {
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/zion-element.php';
		if ( is_object( $elements_manager ) && method_exists( $elements_manager, 'register_element' ) ) {
			$elements_manager->register_element( new \Blocks_Zion_Element() );
		}
	}

	/**
	 * Register Thrive Architect element.
	 *
	 * @param array $elements Existing elements config.
	 * @return array Modified elements config.
	 */
	public static function register_thrive_element( $elements ) {
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/thrive-element.php';
		$elements['blocks'] = blocks_thrive_element_config();
		return $elements;
	}

	/**
	 * Register Breakdance element.
	 *
	 * @return void
	 */
	public static function register_breakdance_element() {
		require_once BLOCKS_PLUGIN_DIR . '/includes/page-builders/breakdance-element.php';
		\Breakdance\Elements\register_element( Blocks_Breakdance_Element::class );
	}

	/**
	 * Register Fusion Builder (Avada) element.
	 *
	 * @return void
	 */
	public static function register_fusion_element() {
		if ( ! function_exists( 'fusion_builder_map' ) ) {
			return;
		}

		$blocks = self::get_all_blocks_for_dropdown();

		fusion_builder_map(
			array(
				'name'      => esc_html__( 'Block', 'blocks' ),
				'shortcode' => 'block',
				'icon'      => 'fusiona-page',
				'preview'   => '',
				'params'    => array(
					array(
						'type'        => 'select',
						'heading'     => esc_html__( 'Select Block', 'blocks' ),
						'description' => esc_html__( 'Choose which block to display', 'blocks' ),
						'param_name'  => 'id',
						'value'       => $blocks,
						'default'     => '',
					),
				),
			)
		);
	}

	/**
	 * Render a block for a page builder context.
	 *
	 * @param int    $block_id      Block post ID.
	 * @param string $empty_message Message when no block selected.
	 * @return string Rendered HTML.
	 */
	public static function render_for_builder( $block_id, $empty_message = '' ) {
		$block_id = absint( $block_id );

		if ( ! empty( $block_id ) ) {
			return do_shortcode( '[block id="' . $block_id . '"]' );
		}

		if ( empty( $empty_message ) ) {
			$empty_message = __( 'Please select a block.', 'blocks' );
		}

		return '<p>' . esc_html( $empty_message ) . '</p>';
	}

	/**
	 * Get all published blocks as ID => title for dropdown selectors.
	 *
	 * @return array<int|string, string> Block ID => title pairs.
	 */
	public static function get_all_blocks_for_dropdown() {
		$cache_key = 'blocks_dropdown_list';
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			/** @var array<int|string, string> $cached */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Inline @var for PHPStan.
			return $cached;
		}

		$blocks = array(
			'' => __( '-- Select Block --', 'blocks' ),
		);

		$args = array(
			'post_type'              => 'wpcmsb_cms_block',
			'posts_per_page'         => -1,
			'orderby'                => 'title',
			'order'                  => 'ASC',
			'post_status'            => 'publish',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$query = new WP_Query( $args );

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_id ) {
				$post_id            = $post_id instanceof WP_Post ? $post_id->ID : (int) $post_id;
				$blocks[ $post_id ] = get_the_title( $post_id );
			}
		}

		set_transient( $cache_key, $blocks, HOUR_IN_SECONDS );

		return $blocks;
	}

	/**
	 * Clear the dropdown cache when blocks are saved or deleted.
	 *
	 * @return void
	 */
	public static function clear_dropdown_cache() {
		delete_transient( 'blocks_dropdown_list' );
	}
}
