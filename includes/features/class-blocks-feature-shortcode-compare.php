<?php
/**
 * Feature comparison shortcode.
 *
 * Renders [blocks-compare] as a Pro/Free comparison table.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders [blocks-compare].
 *
 * @since 026.05.01
 */
final class Blocks_Feature_Shortcode_Compare {

	const SHORTCODE   = 'blocks-compare';
	const OPTION_NAME = 'blocks_feature_enabled';
	const FAQ_PAGE_ID = 0;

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
		if ( $this->settings->get_bool( self::OPTION_NAME ) ) {
			add_action( 'init', array( $this, 'register_shortcode' ), 15 );
		}
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_shortcode(): void {
		if ( post_type_exists( Blocks_Feature_Post_Type::POST_TYPE ) ) {
			add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		}
	}

	/**
	 * @since 026.05.01
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public function render( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'count' => 99 ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		$count = max( 1, (int) $atts['count'] );
		$query = new WP_Query(
			array(
				'post_type'      => Blocks_Feature_Post_Type::POST_TYPE,
				'posts_per_page' => $count,
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		if ( ! $query->have_posts() ) {
			return '';
		}

		$site_name = get_bloginfo( 'name' );
		$html      = sprintf( '<div class="row items-%d"><table class="pro-vs-free"><tbody>', (int) $query->post_count );

		$pro_label = apply_filters( 'blocks_compare_pro_column_label', $site_name );
		$pro_label = is_scalar( $pro_label ) ? (string) $pro_label : '';
		$html     .= '<tr><td style="width: 50%"><h3><strong>' . esc_html( $pro_label ) . '</strong></h3></td>';

		/* translators: %s is the site name. */
		$lite_label = sprintf( __( '%s LITE', 'blocks' ), $site_name );
		$html      .= '<td><h3><strong>' . esc_html( $lite_label ) . '</strong> <span class="fw2 smal">' . esc_html__( 'FREE', 'blocks' ) . '</span></h3></td></tr>';

		$counter = 0;
		while ( $query->have_posts() ) {
			$query->the_post();
			++$counter;
			$post_id  = (int) get_the_ID();
			$terms    = get_the_terms( $post_id, Blocks_Feature_Post_Type::TAXONOMY );
			$category = ( ! empty( $terms ) && is_array( $terms ) ) ? $terms[0]->name : '';

			$html .= '<tr>';
			$html .= sprintf(
				'<td class="pro-desc sr-left%1$d00 item-%1$d"><h4><span class="orange">%2$s </span>%3$s</h4><p>%4$s</p></td>',
				(int) $counter,
				esc_html( $category ),
				esc_html( get_the_title() ),
				wp_kses_post( get_the_content() )
			);

			$free_label = apply_filters( 'blocks_compare_free_column_label', __( 'Free', 'blocks' ) );

			$html .= sprintf(
				'<td class="free-desc sr-left%1$d00 item-%1$d"><h4 class="pholder">%2$s</h4><p>%3$s</p></td>',
				(int) $counter,
				esc_html( is_scalar( $free_label ) ? (string) $free_label : '' ),
				wp_kses_post( get_the_excerpt() )
			);
			$html .= '</tr>';
		}

		$html .= '</tbody></table></div><div class="row"><div class="col-sm-12">' . $this->build_cta_button() . '</div></div>';
		wp_reset_postdata();
		return $html;
	}

	/**
	 * @since 026.05.01
	 * @return string
	 */
	private function build_cta_button(): string {
		$site_name       = get_bloginfo( 'name' );
		$post_id         = (int) get_the_ID();
		$raw_slug        = get_post_field( 'post_name', $post_id );
		$slug            = is_string( $raw_slug ) ? $raw_slug : '';
		$pricing_page_id = apply_filters( 'blocks_feature_pricing_page_id', self::FAQ_PAGE_ID );
		$pricing_page_id = is_scalar( $pricing_page_id ) ? (int) $pricing_page_id : 0;
		$fallback_anchor = apply_filters( 'blocks_cta_anchor', '#get-started' );
		$fallback_anchor = is_scalar( $fallback_anchor ) ? (string) $fallback_anchor : '';
		$url             = ( $pricing_page_id > 0 && is_page( $pricing_page_id ) ) ? home_url( '/pricing' ) : $fallback_anchor;

		/* translators: %s is the site name. */
		$cta_label = sprintf( __( 'Get %s Now', 'blocks' ), $site_name );

		return sprintf(
			'<p class="btn-wrpr xx"><a class="get-it-now cactions %1$s" href="%2$s" data-value="%3$s" title="%4$s"><span>%5$s</span></a></p>',
			esc_attr( $slug ),
			esc_url( $url ),
			esc_attr( 'Get-' . str_replace( ' ', '-', $site_name ) . '-Now-' . $slug ),
			esc_attr( $cta_label ),
			esc_html( $cta_label )
		);
	}
}
