<?php
/**
 * User Enumeration Protection
 *
 * Stateless, no-DB hardening that closes WordPress username-enumeration vectors:
 * REST /wp/v2/users, ?author=N, author archives, oEmbed author, user sitemap,
 * login-error oracle, and Application Passwords. Each control is independently
 * toggled from the Security settings tab.
 *
 * @package Blocks
 */

defined( 'ABSPATH' ) || exit;

/**
 * User enumeration protection handler.
 */
final class Blocks_User_Enumeration {

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/** @param Blocks_Settings_Repository $settings Repository. */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}


	public function register_hooks(): void {
		if ( $this->settings->get_bool( 'blocks_security_stop_user_enum' ) ) {
			add_filter( 'rest_endpoints', array( $this, 'restrict_user_endpoints' ) );
			add_action( 'template_redirect', array( $this, 'block_author_query' ), 0 );
		}

		if ( $this->settings->get_bool( 'blocks_security_disable_author_archives' ) ) {
			add_action( 'template_redirect', array( $this, 'block_author_archives' ), 0 );
		}

		if ( $this->settings->get_bool( 'blocks_security_strip_oembed_author' ) ) {
			add_filter( 'oembed_response_data', array( $this, 'strip_oembed_author' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_disable_user_sitemap' ) ) {
			add_filter( 'wp_sitemaps_add_provider', array( $this, 'drop_user_sitemap' ), 10, 2 );
			add_action( 'template_redirect', array( $this, 'block_user_sitemap_request' ), 0 );
		}

		if ( $this->settings->get_bool( 'blocks_security_generic_login_errors' ) ) {
			add_filter( 'login_errors', array( $this, 'generic_login_error' ) );
		}

		if ( $this->settings->get_bool( 'blocks_security_disable_app_passwords' ) ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
	}

	/**
	 * @param array $endpoints REST endpoint map.
	 * @return array Filtered endpoint map.
	 */
	public function restrict_user_endpoints( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'] );
			unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}


	public function block_author_query(): void {
		if ( is_admin() ) {
			return;
		}
		$author = isset( $_GET['author'] ) && is_string( $_GET['author'] ) ? sanitize_text_field( wp_unslash( $_GET['author'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $author && preg_match( '/^\d+$/', $author ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}


	public function block_author_archives(): void {
		if ( is_author() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * @param mixed $data oEmbed response data.
	 * @return mixed Filtered data.
	 */
	public function strip_oembed_author( $data ) {
		if ( is_array( $data ) ) {
			unset( $data['author_name'], $data['author_url'] );
		}
		return $data;
	}

	/**
	 * @param mixed  $provider Sitemap provider instance (or false).
	 * @param string $name     Provider name.
	 * @return mixed False for the users provider, unchanged otherwise.
	 */
	public function drop_user_sitemap( $provider, $name ) {
		return ( 'users' === $name ) ? false : $provider;
	}


	public function block_user_sitemap_request(): void {
		if ( 'users' === get_query_var( 'sitemap' ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/** @return string Generic error message. */
	public function generic_login_error() {
		return \__( 'Invalid credentials.', 'blocks' );
	}
}
