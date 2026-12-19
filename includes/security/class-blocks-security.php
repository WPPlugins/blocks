<?php
/**
 * Security Hardening
 *
 * - HSTS (HTTP Strict Transport Security) headers
 * - Remove WordPress version from scripts/styles
 * - Remove WordPress version from RSS feeds
 * - Clean up wp_head bloat (feeds, RSD, WLW, generator, etc.)
 * - Remove oEmbed discovery links
 * - Remove REST API and WP JSON links
 * - Remove shortlink tags
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

/**
 * Security hardening handler
 */
final class Blocks_Security {


	private const HSTS_MAX_AGE = 31536000;

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}


	public function register_hooks(): void {
		if ( $this->settings->get_bool( 'blocks_security_hsts' ) ) {
			add_action( 'send_headers', array( $this, 'send_security_headers' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_hide_versions' ) ) {
			add_filter( 'style_loader_src', array( $this, 'remove_version_from_assets' ), 9999 );
			add_filter( 'script_loader_src', array( $this, 'remove_version_from_assets' ), 9999 );
		}

		if ( $this->settings->get_bool( 'blocks_security_hide_generator' ) ) {
			add_filter( 'the_generator', '__return_empty_string' );
		}

		if ( $this->settings->get_bool( 'blocks_security_remove_feeds' ) ) {
			add_action( 'init', array( $this, 'remove_feed_links' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_remove_rsd_wlw' ) ) {
			add_action( 'init', array( $this, 'remove_rsd_wlw_links' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_remove_oembed' ) ) {
			add_action( 'init', array( $this, 'remove_oembed_links' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_remove_rest_api_link' ) ) {
			add_action( 'init', array( $this, 'remove_rest_api_links' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_remove_shortlink' ) ) {
			add_action( 'init', array( $this, 'remove_shortlink' ) );
		}
	}


	public function send_security_headers(): void {
		if ( ! apply_filters( 'blocks_send_hsts_header', true ) ) {
			return;
		}

		$max_age = apply_filters( 'blocks_hsts_max_age', self::HSTS_MAX_AGE );

		header(
			sprintf(
				'Strict-Transport-Security: max-age=%d; includeSubDomains; preload',
				is_scalar( $max_age ) ? (int) $max_age : 0
			)
		);
	}

	/**
	 * @param string $src Asset URL.
	 * @return string URL without version parameter (frontend) or unchanged (admin).
	 */
	public function remove_version_from_assets( string $src ): string {
		if ( is_admin() ) {
			return $src;
		}

		$asset_path  = wp_parse_url( $src, PHP_URL_PATH );
		$blocks_path = wp_parse_url( plugins_url( '/', BLOCKS_PLUGIN ), PHP_URL_PATH );
		if ( is_string( $asset_path ) && is_string( $blocks_path ) && substr( $asset_path, 0, strlen( $blocks_path ) ) === $blocks_path ) {
			return $src;
		}

		if ( strpos( $src, 'ver=' ) !== false ) {
			$src = remove_query_arg( 'ver', $src );
		}
		return $src;
	}


	public function remove_feed_links(): void {
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'feed_links', 2 );
	}


	public function remove_rsd_wlw_links(): void {
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'index_rel_link' );
		remove_action( 'wp_head', 'parent_post_rel_link', 10 );
		remove_action( 'wp_head', 'start_post_rel_link', 10 );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
		remove_action( 'wp_head', 'wp_generator' );
	}


	public function remove_oembed_links(): void {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	}


	public function remove_rest_api_links(): void {
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	}


	public function remove_shortlink(): void {
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
	}
}
