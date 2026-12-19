<?php
/**
 * @package Blocks
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

class Blocks_Plugin {

	private static $instance = null;
	private $version;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->version = BLOCKS_VERSION;
		$this->init_hooks();
	}

	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_init', array( $this, 'version_check' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_action( 'activated_plugin', array( $this, 'activation_redirect' ) );
	}

	public function load_textdomain() {
		Blocks_Post_Types::load_textdomain();
	}

	public function init() {
		Blocks_Post_Types::register();
		do_action( 'blocks_init' );
	}

	public function version_check() {
		$opt = get_option( 'blocks', array() );
		if ( ! is_array( $opt ) ) {
			$opt = array();
		}
		$old_ver = $opt['version'] ?? '0';

		if ( $this->version !== $old_ver ) {
			$opt['version'] = $this->version;
			update_option( 'blocks', $opt );
			delete_option( 'blocks_variables' );
			do_action( 'blocks_updated', $old_ver, $this->version );
		}
	}

	public function plugin_row_meta( $links, $file ) {
		if ( 'blocks/blocks.php' === $file ) {
			$links[] = '<a href="//www.paypal.me/renzojohnson" target="_blank" title="Donate"><strong>Donate</strong></a>';
		}
		return $links;
	}

	public function activation_redirect( $plugin ) {
		if ( BLOCKS_PLUGIN_BASENAME === $plugin ) {
			wp_safe_redirect( admin_url( 'admin.php?page=block' ) );
			exit;
		}
	}

	public function get_version() {
		return $this->version;
	}
}
