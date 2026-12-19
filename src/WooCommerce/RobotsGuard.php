<?php

declare(strict_types=1);

namespace RenzoJohnson\Blocks\WooCommerce;

\defined( 'ABSPATH' ) || exit;

/** Keeps WooCommerce transactional pages noindex in Yoast's robots output. */
final class RobotsGuard {

	private \Blocks_Settings_Repository $settings;
	public const OPTION_ENABLED = 'blocks_woo_robots_guard_enabled';

	/** Mirrors the condition in WooCommerce's own wc_page_no_robots(). */
	private const GUARDED_PAGES = array( 'cart', 'checkout', 'myaccount' );

	public function __construct( \Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		// Late, so a site's own robots customisation still wins if it runs later.
		\add_filter( 'wpseo_robots_array', \Closure::fromCallable( array( $this, 'filter_yoast_robots' ) ), 20 );
	}

	/**
	 * @param mixed $robots Yoast's assembled robots directives.
	 * @return array<string, mixed>
	 */
	public function filter_yoast_robots( $robots ): array {
		$robots = \is_array( $robots ) ? $robots : array();

		if ( ! $this->is_active() ) {
			return $robots;
		}

		if ( isset( $robots['index'] ) && 'noindex' === $robots['index'] ) {
			return $robots;
		}

		if ( ! $this->is_guarded_page() ) {
			return $robots;
		}

		$robots['index'] = 'noindex';

		// Preview hints do not apply to noindex URLs.
		unset( $robots['max-snippet'], $robots['max-image-preview'], $robots['max-video-preview'] );

		return $robots;
	}

	private function is_guarded_page(): bool {
		if ( ! \is_page() ) {
			return false;
		}

		$current = (int) \get_queried_object_id();

		return $current > 0 && \in_array( $current, WooPages::guarded_ids( self::GUARDED_PAGES ), true );
	}

	private function is_active(): bool {
		if ( ! \function_exists( '\wc_get_page_id' ) || ! \defined( 'WPSEO_VERSION' ) ) {
			return false;
		}

		/**
		 * Escape hatch for site owners who want Yoast's stock robots output.
		 *
		 * @param bool $enabled Whether the guard runs.
		 */
		return (bool) \apply_filters( 'blocks_seo_woo_robots_enabled', $this->settings->get_bool( self::OPTION_ENABLED, false ) );
	}
}
