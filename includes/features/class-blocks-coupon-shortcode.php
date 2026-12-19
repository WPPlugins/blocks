<?php
/**
 * WooCommerce coupon-by-category shortcode.
 *
 * Shortcode `[blocks-coupons]` (primary) and `[mercurial-posts]` (alias)
 * render WC `shop_coupon` posts filtered by the `shop-coupon-category`
 * taxonomy. Each match emits `<div class="specials coupon-{ID}"><div
 * class="col-full coupon-{title-slug}">{excerpt}</div></div>`.
 *
 * @package Blocks
 * @since   026.05.11
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Coupon-by-category shortcode.
 *
 * @since 026.05.11
 */
final class Blocks_Coupon_Shortcode {

	const OPTION_NAME       = 'blocks_coupon_shortcode_enabled';
	const SHORTCODE_PRIMARY = 'blocks-coupons';
	const SHORTCODE_LEGACY  = 'mercurial-posts';
	const DEFAULT_TAXONOMY  = 'shop-coupon-category';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.11
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
	}

	/**
	 * @since 026.05.11
	 * @return void
	 */
	public function on_plugins_loaded(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_shortcode( self::SHORTCODE_PRIMARY, array( $this, 'render' ) );
		add_shortcode( self::SHORTCODE_LEGACY, array( $this, 'render' ) );
	}

	/**
	 * @since 026.05.11
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'type'  => 'shop_coupon',
				'cat'   => '',
				'count' => 1,
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE_PRIMARY
		);

		$taxonomy = apply_filters( 'blocks_coupon_shortcode_taxonomy', self::DEFAULT_TAXONOMY );
		$taxonomy = is_scalar( $taxonomy ) ? (string) $taxonomy : '';

		$args = array(
			'post_type'      => sanitize_key( $atts['type'] ),
			'posts_per_page' => (int) $atts['count'],
			'post_status'    => 'publish',
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);

		if ( ! empty( $atts['cat'] ) ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required for taxonomy filter; per-shortcode-call so not a global drag.
				array(
					'taxonomy' => $taxonomy,
					'field'    => 'name',
					'terms'    => sanitize_text_field( $atts['cat'] ),
				),
			);
		}

		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			$empty_msg = apply_filters(
				'blocks_coupon_shortcode_empty_message',
				__( 'New Special Discounts Coming Soon!', 'blocks' )
			);
			$empty_msg = is_scalar( $empty_msg ) ? (string) $empty_msg : '';
			return '<p>' . esc_html( $empty_msg ) . '</p>';
		}

		$html = '';

		while ( $query->have_posts() ) {
			$query->the_post();

			$post_id    = (int) get_the_ID();
			$post_title = strtolower( (string) get_the_title() );

			$html .= sprintf(
				'<div class="specials coupon-%d"><div class="col-full coupon-%s">%s</div></div>',
				$post_id,
				esc_attr( $post_title ),
				get_the_excerpt()
			);
		}

		wp_reset_postdata();

		return $html;
	}
}
