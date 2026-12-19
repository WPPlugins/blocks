<?php
defined( 'ABSPATH' ) || exit;

final class Blocks_Hide_Login {

	const OPTION_ENABLED        = 'blocks_hide_login_enabled';
	const OPTION_LOGIN_SLUG     = 'blocks_login_slug';
	const OPTION_REDIRECT_SLUG  = 'blocks_login_redirect_slug';
	const DEFAULT_REDIRECT_SLUG = '404';

	/** @var Blocks_Settings_Repository */
	private Blocks_Settings_Repository $settings;

	/**
	 * @param Blocks_Settings_Repository $settings Repository.
	 */
	public function __construct( Blocks_Settings_Repository $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		if ( ! $this->is_enabled() ) {
			return;
		}

		add_action( 'wp_loaded', array( $this, 'serve_custom_login' ), 1 );
		add_action( 'wp_loaded', array( $this, 'block_default_login' ), 1 );

		add_filter( 'login_url', array( $this, 'filter_login_url' ), 9999, 3 );
		add_filter( 'site_url', array( $this, 'filter_site_url' ), 9999, 4 );
		add_filter( 'network_site_url', array( $this, 'filter_network_site_url' ), 9999, 3 );
		add_filter( 'wp_redirect', array( $this, 'filter_redirect' ), 9999, 2 );
		add_filter( 'lostpassword_url', array( $this, 'filter_lostpassword_url' ), 9999, 2 );

		add_action( 'wp_logout', array( $this, 'handle_logout' ), 1 );

		add_action( 'login_head', array( $this, 'add_noindex' ) );
	}



	public function is_enabled() {
		if ( ! $this->settings->get_bool( self::OPTION_ENABLED ) ) {
			return false;
		}
		return '' !== $this->settings->get_string( self::OPTION_LOGIN_SLUG );
	}

	public function get_login_slug() {
		return $this->settings->get_string( self::OPTION_LOGIN_SLUG );
	}

	public function get_redirect_slug() {
		$slug = $this->settings->get_string( self::OPTION_REDIRECT_SLUG, self::DEFAULT_REDIRECT_SLUG );
		return '' !== $slug ? $slug : self::DEFAULT_REDIRECT_SLUG;
	}

	public function get_custom_login_url( $scheme = null ) {
		return home_url( $this->get_login_slug(), $scheme );
	}

	public function get_redirect_url() {
		return home_url( $this->get_redirect_slug() );
	}



	private function get_request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		return is_string( $path ) ? $path : '';
	}

	private function is_custom_login_request() {
		$path = trim( $this->get_request_path(), '/' );
		return $path === $this->get_login_slug();
	}

	private function is_blocked_request() {
		$path = $this->get_request_path();

		if ( '/wp-admin/admin-ajax.php' === $path ) {
			return false;
		}

		if ( '/wp-admin/admin-post.php' === $path ) {
			return false;
		}

		if ( '/wp-cron.php' === $path ) {
			return false;
		}

		if ( preg_match( '/\.(css|js|png|jpg|jpeg|gif|svg|ico|woff|woff2|ttf|eot)$/i', $path ) ) {
			return false;
		}

		if ( strpos( $path, '/wp-login.php' ) === 0 ) {
			return true;
		}

		if ( strpos( $path, '/wp-signup.php' ) === 0 || strpos( $path, '/wp-register.php' ) === 0 ) {
			return true;
		}

		if ( strpos( $path, '/wp-admin' ) === 0 && ! is_user_logged_in() ) {
			return true;
		}

		return false;
	}



	public function serve_custom_login() {
		if ( ! $this->is_custom_login_request() ) {
			return;
		}

		global $pagenow;
		$pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

		$user_login    = '';
		$error         = '';
		$interim_login = null;

		require_once ABSPATH . 'wp-login.php';
		exit;
	}

	public function block_default_login() {
		if ( ! $this->is_blocked_request() ) {
			return;
		}

		if ( is_user_logged_in() ) {
			return;
		}

		status_header( 404 );
		nocache_headers();

		$template_dir = get_template_directory();
		if ( file_exists( $template_dir . '/404.php' ) ) {
			include $template_dir . '/404.php';
		} else {
			echo '<!DOCTYPE html><html><head><title>Not Found</title></head><body><h1>Not Found</h1></body></html>';
		}
		exit;
	}



	public function filter_login_url( $login_url, $redirect, $force_reauth ) {
		$custom_url = $this->get_custom_login_url();

		if ( ! empty( $redirect ) ) {
			$custom_url = add_query_arg( 'redirect_to', rawurlencode( $redirect ), $custom_url );
		}

		if ( $force_reauth ) {
			$custom_url = add_query_arg( 'reauth', '1', $custom_url );
		}

		return $custom_url;
	}

	public function filter_site_url( $url, $path, $scheme, $blog_id ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP site_url filter signature requires $blog_id.
		if ( 'wp-login.php' === $path || ( is_string( $path ) && strpos( $path, 'wp-login.php?' ) === 0 ) ) {
			$query = '';
			if ( strpos( $path, '?' ) !== false ) {
				$query = substr( $path, strpos( $path, '?' ) );
			}
			return $this->get_custom_login_url( $scheme ) . $query;
		}
		return $url;
	}

	public function filter_network_site_url( $url, $path, $scheme ) {
		if ( is_string( $path ) && strpos( $path, 'wp-login.php' ) !== false ) {
			$query = '';
			if ( strpos( $path, '?' ) !== false ) {
				$query = substr( $path, strpos( $path, '?' ) );
			}
			return $this->get_custom_login_url( $scheme ) . $query;
		}
		return $url;
	}

	public function filter_redirect( $location, $status ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP wp_redirect filter signature requires $status.
		if ( is_string( $location ) && strpos( $location, 'wp-login.php' ) !== false ) {
			$location = str_replace( 'wp-login.php', $this->get_login_slug(), $location );
		}
		return $location;
	}

	public function filter_lostpassword_url( $lostpassword_url, $redirect ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- WP lostpassword_url filter signature requires $redirect.
		if ( strpos( $lostpassword_url, 'wp-login.php' ) !== false ) {
			$lostpassword_url = str_replace( 'wp-login.php', $this->get_login_slug(), $lostpassword_url );
		}
		return $lostpassword_url;
	}



	public function handle_logout() {
		wp_safe_redirect( add_query_arg( 'loggedout', 'true', $this->get_custom_login_url() ) );
		exit;
	}



	public function add_noindex() {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	}
}
