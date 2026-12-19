<?php
/**
 * Changelog shortcode.
 *
 * Renders [changelog plugin="..."] using Release post type entries filtered
 * by the changelog_plugin taxonomy. Two-column layout with `<details>`
 * accordions for Improvements/Fixes/Patches and `@graph` JSON-LD schema
 * (per-release CreativeWork nodes only).
 *
 * CSS class prefix is filterable via `blocks_changelog_class_prefix` so
 * sites with existing stylesheets can keep their class names.
 *
 * @package Blocks
 * @since   026.05.01
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders [changelog plugin="plugin-slug"].
 *
 * @since 026.05.01
 */
final class Blocks_Changelog_Shortcode {

	const SHORTCODE   = 'changelog';
	const OPTION_NAME = 'blocks_release_enabled';

	private const SECTION_KEYS = array( 'improvements', 'fixes', 'patches' );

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
		if ( ! $this->settings->get_bool( self::OPTION_NAME ) ) {
			return;
		}
		add_action( 'init', array( $this, 'register_shortcode' ), 15 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_styles' ) );
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_shortcode(): void {
		if ( post_type_exists( Blocks_Release_Post_Type::POST_TYPE ) ) {
			add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
		}
	}

	/**
	 * @since 026.05.11
	 * @return string
	 */
	private function get_class_prefix(): string {
		$prefix = apply_filters( 'blocks_changelog_class_prefix', 'blocks-changelog' );
		$prefix = is_scalar( $prefix ) ? (string) $prefix : '';
		return '' === $prefix ? 'blocks-changelog' : $prefix;
	}

	/**
	 * @since 026.05.01
	 * @return void
	 */
	public function register_styles(): void {
		$prefix = $this->get_class_prefix();
		wp_register_style( $prefix, false, array(), BLOCKS_VERSION );
		wp_add_inline_style( $prefix, $this->build_styles( $prefix ) );
	}

	/**
	 * @since 026.05.01
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public function render( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'plugin' => '',
				'count'  => -1,
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);

		$plugin_slug = sanitize_title( (string) $atts['plugin'] );
		if ( '' === $plugin_slug ) {
			return '';
		}

		$count = (int) $atts['count'];
		if ( 0 === $count ) {
			$count = -1;
		}

		$query = new WP_Query(
			array(
				'post_type'      => Blocks_Release_Post_Type::POST_TYPE,
				'posts_per_page' => $count,
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => Blocks_Release_Post_Type::TAXONOMY,
						'field'    => 'slug',
						'terms'    => $plugin_slug,
					),
				),
			)
		);

		if ( ! $query->have_posts() ) {
			return '';
		}

		$plugin_name = $this->resolve_plugin_name( $plugin_slug );
		$prefix      = $this->get_class_prefix();

		$html  = sprintf( '<div class="%s" data-plugin="%s">', esc_attr( $prefix ), esc_attr( $plugin_slug ) );
		$html .= sprintf( '<div class="%s-head">', esc_attr( $prefix ) );
		$html .= sprintf( '<span class="%s-col-version">%s</span>', esc_attr( $prefix ), esc_html__( 'Version', 'blocks' ) );
		$html .= sprintf( '<span class="%s-col-desc">%s</span>', esc_attr( $prefix ), esc_html__( 'Description', 'blocks' ) );
		$html .= '</div>';
		$html .= sprintf( '<hr class="%s-hr">', esc_attr( $prefix ) );

		$schema_releases = array();
		$entry_index     = 0;

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id = (int) get_the_ID();

			$version      = (string) get_the_title();
			$date_display = self::date_string( 'M j, Y' );
			$date_iso     = self::date_string( 'Y-m-d' );

			$release_title = self::meta_string( $post_id, '_release_title' );
			$summary       = self::meta_string( $post_id, '_release_summary' );

			$html .= sprintf( '<article class="%s-entry" id="%s">', esc_attr( $prefix ), esc_attr( $version ) );

			$html .= sprintf( '<div class="%s-version">', esc_attr( $prefix ) );
			$html .= sprintf( '<p class="%s-version-number">%s</p>', esc_attr( $prefix ), esc_html( $version ) );
			$html .= sprintf(
				'<time class="%s-date" datetime="%s">%s</time>',
				esc_attr( $prefix ),
				esc_attr( $date_iso ),
				esc_html( $date_display )
			);
			$html .= '</div>';

			$html .= sprintf( '<div class="%s-description">', esc_attr( $prefix ) );

			if ( '' !== $release_title || '' !== $summary ) {
				$html .= sprintf( '<div class="%s-header">', esc_attr( $prefix ) );
				if ( '' !== $release_title ) {
					$html .= sprintf( '<p class="%s-title"><strong>%s</strong></p>', esc_attr( $prefix ), esc_html( $release_title ) );
				}
				if ( '' !== $summary ) {
					$html .= sprintf( '<p class="%s-summary">%s</p>', esc_attr( $prefix ), esc_html( $summary ) );
				}
				$html .= '</div>';
			}

			$html .= sprintf( '<div class="%s-details">', esc_attr( $prefix ) );

			$section_labels = array(
				'improvements' => __( 'Improvements', 'blocks' ),
				'fixes'        => __( 'Fixes', 'blocks' ),
				'patches'      => __( 'Patches', 'blocks' ),
			);

			foreach ( self::SECTION_KEYS as $key ) {
				$label = isset( $section_labels[ $key ] ) ? $section_labels[ $key ] : '';

				$items     = $this->parse_lines( self::meta_string( $post_id, '_release_' . $key ) );
				$count_i   = count( $items );
				$open_attr = ( 0 === $entry_index && $count_i > 0 ) ? ' open' : '';

				$html .= sprintf( '<details class="%s-section"%s>', esc_attr( $prefix ), $open_attr );
				$html .= sprintf( '<summary>%s (%d)</summary>', esc_html( $label ), $count_i );

				if ( $count_i > 0 ) {
					$html .= '<ul>';
					foreach ( $items as $item ) {
						$html .= '<li>' . esc_html( $item ) . '</li>';
					}
					$html .= '</ul>';
				}

				$html .= '</details>';
			}

			$html .= '</div>';
			$html .= '</div>';
			$html .= '</article>';

			$schema_releases[] = array(
				'version'     => $version,
				'date'        => $date_iso,
				'description' => '' !== $summary ? $summary : $release_title,
			);

			++$entry_index;
		}

		$html .= '</div>';

		$html .= $this->build_schema( $schema_releases );

		wp_enqueue_style( $prefix );
		wp_reset_postdata();
		return $html;
	}

	/**
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string
	 */
	private static function meta_string( int $post_id, string $key ): string {
		$value = get_post_meta( $post_id, $key, true );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * @param string $format Date format.
	 * @return string
	 */
	private static function date_string( string $format ): string {
		$value = get_the_date( $format );
		return is_string( $value ) ? $value : '';
	}

	/**
	 * @since 026.05.01
	 * @param string $slug Term slug.
	 * @return string
	 */
	private function resolve_plugin_name( string $slug ): string {
		$term = get_term_by( 'slug', $slug, Blocks_Release_Post_Type::TAXONOMY );
		return $term instanceof WP_Term ? $term->name : $slug;
	}

	/**
	 * @since 026.05.01
	 * @param string $text Raw value.
	 * @return list<string>
	 */
	private function parse_lines( string $text ): array {
		$items = array();
		foreach ( explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", $text ) ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$items[] = $line;
			}
		}
		return $items;
	}

	/**
	 * @since 026.05.01
	 * @param list<array{version: string, date: string, description: string}> $releases Release rows.
	 * @return string
	 */
	private function build_schema( array $releases ): string {
		if ( empty( $releases ) ) {
			return '';
		}

		$graph = array();

		foreach ( $releases as $release ) {
			$graph[] = array(
				'@type'         => 'CreativeWork',
				'@id'           => '#release-' . sanitize_title( $release['version'] ),
				'name'          => 'Version ' . $release['version'],
				'datePublished' => $release['date'],
				'description'   => $release['description'],
			);
		}

		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
		);

		return false === $json ? '' : '<script type="application/ld+json">' . $json . '</script>';
	}

	/**
	 * @since 026.05.11
	 * @param string $p Filtered class prefix.
	 * @return string
	 */
	private function build_styles( string $p ): string {
		return '
.' . $p . ' {
    max-width: 100%;
}
.' . $p . '-head {
    display: grid;
    grid-template-columns: 130px 1fr;
    gap: 24px;
    padding: 0 0 8px;
}
.' . $p . '-col-version,
.' . $p . '-col-desc {
    font-size: 14px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.' . $p . '-hr {
    border: none;
    border-top: 1px solid #e2e8f0;
    margin: 0 0 32px;
}
.' . $p . '-entry {
    display: grid;
    grid-template-columns: 130px 1fr;
    gap: 24px;
    margin-bottom: 32px;
}
.' . $p . '-version {
    padding-top: 24px;
}
.' . $p . '-version-number {
    font-size: 18px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 4px;
}
.' . $p . '-date {
    font-size: 13px;
    color: #94a3b8;
    display: block;
}
.' . $p . '-description {
    background: #f8fafc;
    border-radius: 12px;
    padding: 28px 32px;
}
.' . $p . '-header {
    margin-bottom: 20px;
}
.' . $p . '-title {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
    line-height: 1.3;
}
.' . $p . '-summary {
    font-size: 14px;
    color: #64748b;
    margin: 0;
    line-height: 1.5;
}
.' . $p . '-details {
    border-top: 1px solid #e2e8f0;
    padding-top: 4px;
}
.' . $p . '-section {
    border-bottom: 1px solid #e2e8f0;
}
.' . $p . '-section:last-child {
    border-bottom: none;
}
.' . $p . '-section > summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 0;
    font-size: 14px;
    font-weight: 500;
    color: #475569;
    cursor: pointer;
    list-style: none;
}
.' . $p . '-section > summary::-webkit-details-marker {
    display: none;
}
.' . $p . '-section > summary::after {
    content: "";
    width: 20px;
    height: 20px;
    background: url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2720%27 height=%2720%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%2394a3b8%27 stroke-width=%272%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Cpolyline points=%276 9 12 15 18 9%27%3E%3C/polyline%3E%3C/svg%3E") center/contain no-repeat;
    flex-shrink: 0;
    transition: transform 0.2s;
}
.' . $p . '-section[open] > summary::after {
    transform: rotate(180deg);
}
.' . $p . '-section ul {
    margin: 0 0 16px;
    padding: 0 0 0 20px;
}
.' . $p . '-section li {
    font-size: 14px;
    color: #334155;
    line-height: 1.7;
    padding: 2px 0;
}
@media (max-width: 768px) {
    .' . $p . '-head,
    .' . $p . '-entry {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    .' . $p . '-col-desc {
        display: none;
    }
    .' . $p . '-description {
        padding: 20px;
    }
    .' . $p . '-header {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}';
	}
}
