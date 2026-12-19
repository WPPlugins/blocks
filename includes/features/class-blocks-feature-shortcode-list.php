<?php
/**
 * Feature list shortcode.
 *
 * Renders [blocks-features count="N"] as an accessible checklist.
 * Items with non-string permalinks (private CPT) get the URL omitted, but
 * still appear in the list — preserving `numberOfItems` consistency.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders [blocks-features].
 *
 * @since 026.05.01
 */
final class Blocks_Feature_Shortcode_List {

	const SHORTCODE   = 'blocks-features';
	const OPTION_NAME = 'blocks_feature_enabled';
	const SVG_CHECK   = '<svg aria-hidden="true" viewBox="0 0 2048 2048" fill="#00be28"><path d="M808 2053Q714 2053 654 1984L251 1517Q222 1484 211 1455Q200 1425 200 1392Q200 1317 250 1268Q300 1218 377 1218Q459 1218 512 1280L805 1623L1393 703Q1425 654 1461 633Q1497 613 1548 613Q1624 613 1675 662Q1726 711 1726 785Q1726 811 1718 840Q1709 868 1689 898L970 1973Q916 2053 808 2053Z"/></svg>';

	/**
	 * Settings repository.
	 *
	 * @var Blocks_Settings_Repository
	 */
	private Blocks_Settings_Repository $settings;

	/**
	 * Constructor.
	 *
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
		if ( $this->settings->get_bool( self::OPTION_NAME ) ) {
			add_action( 'init', array( $this, 'register_shortcode' ), 15 );
		}
	}

	/**
	 * Register shortcode after CPT registration.
	 *
	 * @since 026.05.01
	 * @return void
	 */
	public function register_shortcode(): void {
		if ( post_type_exists( Blocks_Feature_Post_Type::POST_TYPE ) ) {
			add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		}
	}

	/**
	 * Render shortcode.
	 *
	 * @since 026.05.01
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public function render( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'count' => 14 ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		$query = new WP_Query(
			array(
				'post_type'      => Blocks_Feature_Post_Type::POST_TYPE,
				'posts_per_page' => (int) $atts['count'],
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		if ( ! $query->have_posts() ) {
			return '';
		}

		$features = array();
		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id    = (int) get_the_ID();
			$terms      = get_the_terms( $post_id, Blocks_Feature_Post_Type::TAXONOMY );
			$category   = ( ! empty( $terms ) && is_array( $terms ) ) ? $terms[0]->slug : '';
			$features[] = array(
				'title'    => get_the_title(),
				'category' => $category,
				'url'      => get_permalink(),
			);
		}
		wp_reset_postdata();

		$html = '<div class="cm-features"><ul>';
		foreach ( $features as $i => $feature ) {
			$badge = '' === $feature['category'] ? '' : sprintf(
				'<span hidden aria-hidden="true" data-badge="%1$s">%2$s</span>',
				esc_attr( $feature['category'] ),
				esc_html( $feature['category'] )
			);
			$html .= sprintf(
				'<li class="sr-left%1$d00"><span class="check" aria-hidden="true">%2$s</span>%3$s %4$s</li>',
				(int) $i,
				self::SVG_CHECK,
				$badge,
				esc_html( $feature['title'] )
			);
		}
		$html .= '</ul></div>';
		// Private feature entries have no canonical URLs for valid ItemList schema.
		return $html;
	}

}
