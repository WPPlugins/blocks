<?php
/**
 * FAQ shortcode.
 *
 * Renders FAQ posts as [blocks-faqs count="N"]. Outputs FAQPage
 * JSON-LD structured data and a CTA button. Default `FAQ_PAGE_ID = 0`
 * means the CTA falls back to the anchor returned by the
 * `blocks_cta_anchor` filter (default `#get-started`); sites that
 * have a dedicated /faq page can filter `blocks_faq_pricing_page_id`.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * [blocks-faqs] shortcode renderer.
 *
 * @since 026.05.01
 */
final class Blocks_Faq_Shortcode {

	const SHORTCODE   = 'blocks-faqs';
	const OPTION_NAME = 'blocks_faq_enabled';
	const FAQ_PAGE_ID = 0;

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_shortcode' ), 15 );
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_shortcode(): void {
		if ( ! post_type_exists( Blocks_Faq_Post_Type::POST_TYPE ) ) {
			return;
		}
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
	}

	/**
	 * @since 026.05.01
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'count' => 10 ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		$query = new WP_Query(
			array(
				'post_type'      => Blocks_Faq_Post_Type::POST_TYPE,
				'posts_per_page' => (int) $atts['count'],
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		if ( ! $query->have_posts() ) {
			return '';
		}

		$html      = '<div class="row faqs cols-2">';
		$faq_items = array();
		$counter   = 0;

		while ( $query->have_posts() ) {
			$query->the_post();
			++$counter;
			$title = get_the_title();

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw post content by design; authors are trusted.
			$html .= sprintf(
				'<div class="col col-sm-6 sr-left%1$d00 %2$s"><div class="col-inner"><div><h3>%3$s</h3><div>%4$s</div></div></div></div>',
				(int) $counter,
				esc_attr( strtolower( $title ) ),
				esc_html( $title ),
				get_the_content()
			);

			$answer = wp_strip_all_tags( get_the_content() );
			$answer = (string) preg_replace( '/[\r\n]+/', ' ', $answer );
			$answer = (string) preg_replace( '/\s+/', ' ', trim( $answer ) );

			$faq_items[] = array(
				'@type'          => 'Question',
				'name'           => $title,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}

		$html .= '</div>';
		$html .= $this->render_schema( $faq_items );
		$html .= '<div class="row"><div class="col-sm-12">' . $this->build_cta_button() . '</div></div>';

		wp_reset_postdata();
		return $html;
	}

	/**
	 * @since 026.05.01
	 * @param array<int, array<string, mixed>> $faq_items Items.
	 * @return string
	 */
	private function render_schema( array $faq_items ): string {
		if ( empty( $faq_items ) ) {
			return '';
		}

		$json = wp_json_encode(
			array(
				'@context'   => 'https://schema.org',
				'@type'      => 'FAQPage',
				'mainEntity' => $faq_items,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
		);

		return false === $json ? '' : '<script type="application/ld+json">' . $json . '</script>';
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
		$pricing_page_id = apply_filters( 'blocks_faq_pricing_page_id', self::FAQ_PAGE_ID );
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
