<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\WooCommerce;

\defined( 'ABSPATH' ) || exit;

final class SitemapGuard {

	private \Blocks_Settings_Repository $settings;
	public const OPTION_ENABLED = 'blocks_woo_sitemap_guard_enabled';

	private const GUARDED_PAGES = array( 'cart', 'checkout', 'myaccount' );
	private const QUERY_FLAG    = 'blocks_sitemap_guarded_ids';

	public function __construct( \Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		\add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', \Closure::fromCallable( array( $this, 'filter_yoast_excluded_ids' ) ) );
		\add_filter( 'wp_sitemaps_posts_query_args', \Closure::fromCallable( array( $this, 'filter_core_query_args' ) ), 10, 2 );
		\add_filter( 'the_posts', \Closure::fromCallable( array( $this, 'filter_core_results' ) ), 10, 2 );
	}

	/**
	 * @param mixed $excluded
	 * @return array<int, int>
	 */
	public function filter_yoast_excluded_ids( $excluded ): array {
		$excluded = \is_array( $excluded ) ? \array_values( \array_filter( \array_map( '\intval', $excluded ) ) ) : array();

		if ( ! $this->is_active() ) {
			return $excluded;
		}

		return \array_values( \array_unique( \array_merge( $excluded, WooPages::guarded_ids( self::GUARDED_PAGES ) ) ) );
	}

	/**
	 * @param mixed $args
	 * @param mixed $post_type
	 * @return array<string, mixed>
	 */
	public function filter_core_query_args( $args, $post_type = '' ): array {
		$args = \is_array( $args ) ? $args : array();

		if ( 'page' !== $post_type || ! $this->is_active() ) {
			return $args;
		}

		$guarded = WooPages::guarded_ids( self::GUARDED_PAGES );

		if ( array() !== $guarded ) {
			$args[ self::QUERY_FLAG ] = $guarded;
		}

		return $args;
	}

	/**
	 * @param mixed $posts
	 * @param mixed $query
	 * @return mixed
	 */
	public function filter_core_results( $posts, $query = null ) {
		if ( ! \is_array( $posts ) || ! $query instanceof \WP_Query ) {
			return $posts;
		}

		$guarded = $query->get( self::QUERY_FLAG );

		if ( ! \is_array( $guarded ) || array() === $guarded ) {
			return $posts;
		}

		$kept = array();
		foreach ( $posts as $post ) {
			if ( $post instanceof \WP_Post && \in_array( $post->ID, $guarded, true ) ) {
				continue;
			}
			$kept[] = $post;
		}

		return $kept;
	}

	private function is_active(): bool {
		if ( ! \function_exists( '\wc_get_page_id' ) ) {
			return false;
		}

		return (bool) \apply_filters( 'blocks_seo_woo_sitemap_enabled', $this->settings->get_bool( self::OPTION_ENABLED, false ) );
	}
}
